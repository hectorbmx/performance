import type { PluginListenerHandle } from '@capacitor/core';
import type { SpeechRecognitionPlugin } from '@capgo/capacitor-speech-recognition';

interface Controls {
  stop?: () => void | Promise<void>;
  cancel?: () => void | Promise<void>;
}

function recognitionError(code: string, message: string) {
  const detail = code + ' ' + message;
  if (/permission|denied|not authorized/i.test(detail)) {
    return new Error('Activa Micrófono y Reconocimiento de voz para la app en Ajustes del iPhone.');
  }
  if (/audio.session|audio.engine|microphone/i.test(detail)) {
    return new Error('No se pudo iniciar el micrófono. Cierra otras apps que usen audio e intenta de nuevo.');
  }
  if (/unsupported.locale/i.test(detail)) return new Error('Este iPhone no admite el dictado en español de México.');
  if (/network|internet|connection|offline/i.test(detail)) return new Error('Revisa tu conexión a internet e intenta dictar de nuevo.');
  if (/no speech|no.match|no.speech/i.test(detail)) return new Error('No se detectó voz. Acerca el iPhone e intenta de nuevo.');
  const reason = message || 'Reconocimiento de voz no disponible.';
  return new Error('Dictado de iPhone: ' + reason + (code ? ' (' + code + ')' : ''));
}

export async function dictateOnIos(
  speech: SpeechRecognitionPlugin, controls: Controls, isCurrent: () => boolean,
): Promise<string> {
  const listeners: PluginListenerHandle[] = [];
  let transcript = '';
  let failure: Error | undefined;
  let finish!: () => void;
  const stopped = new Promise<void>(resolve => { finish = resolve; });

  try {
    // iOS rejects a pending final-only start() when stop() ends capture.
    // Subscribe before starting and retain the latest non-empty hypothesis.
    listeners.push(await speech.addListener('partialResults', event => {
      const text = event.matches?.[0]?.trim();
      if (text && isCurrent()) transcript = text;
    }));
    listeners.push(await speech.addListener('error', event => {
      failure = recognitionError(event.code, event.message);
      finish();
    }));
    listeners.push(await speech.addListener('listeningState', event => {
      if (event.state === 'stopped') finish();
    }));
    if (!isCurrent()) return '';

    controls.cancel = async () => {
      finish();
      await speech.forceStop();
    };
    await speech.start({language: 'es-MX', maxResults: 1, partialResults: true});
    if (!isCurrent()) return '';
    controls.stop = async () => {
      await speech.stop();
      finish();
    };
    await stopped;
    if (!isCurrent()) return '';
    if (!transcript && failure) throw failure;
    return transcript;
  } catch (error) {
    if (!isCurrent()) return '';
    throw failure ?? recognitionError('', error instanceof Error ? error.message : String(error));
  } finally {
    await Promise.allSettled(listeners.map(listener => listener.remove()));
  }
}

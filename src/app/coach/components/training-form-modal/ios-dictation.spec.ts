import type { SpeechRecognitionPlugin } from '@capgo/capacitor-speech-recognition';
import { dictateOnIos } from './ios-dictation';

describe('iPhone training dictation', () => {
  function setup() {
    const events: Record<string, (value: any) => void> = {};
    const remove = jasmine.createSpy().and.resolveTo();
    const controls: {stop?: () => Promise<void>; cancel?: () => Promise<void>} = {};
    const speech = {
      addListener: async (key: string, cb: (value: any) => void) => {
        events[key] = cb;
        return {remove};
      },
      start: jasmine.createSpy().and.resolveTo({}),
      stop: jasmine.createSpy().and.resolveTo(),
      forceStop: jasmine.createSpy().and.resolveTo(),
    };
    let active = true;
    const result = dictateOnIos(speech as unknown as SpeechRecognitionPlugin, controls, () => active);
    return {events, remove, controls, speech, result, close: () => { active = false; }};
  }

  it('keeps the latest text when stop returns without a final match', async () => {
    const s = setup();
    await new Promise(resolve => setTimeout(resolve, 0));
    expect(s.speech.start).toHaveBeenCalledWith({language: 'es-MX', partialResults: true, maxResults: 1});
    s.events['partialResults']({matches: ['tres']});
    s.events['partialResults']({matches: ['tres series']});
    s.events['partialResults']({matches: []});
    await s.controls.stop!();
    expect(await s.result).toBe('tres series');
    expect(s.remove).toHaveBeenCalledTimes(3);
  });

  it('takes the correction during stopping and finishes automatically', async () => {
    const s = setup();
    await new Promise(resolve => setTimeout(resolve, 0));
    s.events['listeningState']({state: 'stopping'});
    s.events['partialResults']({matches: ['sentadilla']});
    s.events['listeningState']({state: 'stopped'});
    expect(await s.result).toBe('sentadilla');
  });

  it('discards dictation when the editor closes', async () => {
    const s = setup();
    await new Promise(resolve => setTimeout(resolve, 0));
    s.events['partialResults']({matches: ['texto']});
    s.close();
    await s.controls.cancel!();
    expect(await s.result).toBe('');
    expect(s.speech.forceStop).toHaveBeenCalled();
  });

  it('reports an audio engine failure and removes listeners', async () => {
    const s = setup();
    await new Promise(resolve => setTimeout(resolve, 0));
    s.events['error']({code: 'AUDIO_ENGINE_START_FAILED', message: 'error'});
    await expectAsync(s.result).toBeRejectedWithError(/micrófono/);
    expect(s.remove).toHaveBeenCalledTimes(3);
  });
});

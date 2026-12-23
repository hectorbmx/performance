<p>{{ $purpose === 'verify' ? 'Confirma tu correo para empezar.' : 'Usa este código para cambiar tu contraseña.' }}</p>
<p>Tu código es: <strong>{{ $code }}</strong></p>
@if($purpose === 'reset')
    <p>Abre <a href="{{ route('app.password-recovery.show') }}">esta página para recuperar tu contraseña</a> o escribe el código en la app.</p>
@else
    <p>Escríbelo dentro de la app.</p>
@endif
<p>Vence en 15 minutos y solo puede usarse una vez.</p>
<p>Si no solicitaste este mensaje, puedes ignorarlo. No compartas el código.</p>

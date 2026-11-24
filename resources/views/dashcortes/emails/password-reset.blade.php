<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Recuperação de senha | DashCortes</title>
</head>
<body style="margin:0;padding:0;background-color:#f5f3ee;font-family:Arial,Helvetica,sans-serif;color:#24231f;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">
        Use o botão deste e-mail para criar uma nova senha para sua conta DashCortes.
    </div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f5f3ee;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;background-color:#ffffff;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td align="center" style="background-color:#1f211e;padding:28px 24px;">
                            <img src="{{ asset('dashcortes-assets/logo-d7.png') }}" width="86" height="86" alt="DashCortes" style="display:block;width:86px;height:86px;border:0;outline:none;text-decoration:none;">
                            <p style="margin:14px 0 0;color:#f1cf80;font-size:12px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;">DashCortes</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px 32px 20px;">
                            <p style="margin:0 0 10px;color:#77736a;font-size:14px;">Olá, {{ $nome }}.</p>
                            <h1 style="margin:0 0 16px;color:#24231f;font-size:25px;line-height:1.3;">Vamos recuperar sua senha?</h1>
                            <p style="margin:0 0 26px;color:#5e5b53;font-size:15px;line-height:1.7;">
                                Recebemos um pedido para redefinir a senha da sua conta. Clique no botão abaixo para escolher uma nova senha.
                            </p>
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto 26px;">
                                <tr>
                                    <td align="center" bgcolor="#d5a94d" style="border-radius:8px;">
                                        <a href="{{ $urlRedefinicao }}" style="display:inline-block;padding:14px 24px;border:1px solid #d5a94d;border-radius:8px;color:#211b0d;font-size:15px;font-weight:bold;text-decoration:none;">Criar nova senha</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 12px;color:#77736a;font-size:13px;line-height:1.6;">
                                Este link expira em {{ $validadeMinutos }} minutos. Se você não pediu a recuperação, ignore este e-mail; sua senha continuará a mesma.
                            </p>
                            <p style="margin:0;color:#77736a;font-size:12px;line-height:1.6;word-break:break-word;">
                                Se o botão não funcionar, copie e cole este endereço no navegador:<br>
                                <a href="{{ $urlRedefinicao }}" style="color:#86651f;">{{ $urlRedefinicao }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 32px 26px;border-top:1px solid #eeeae2;color:#918d84;font-size:12px;line-height:1.6;text-align:center;">
                            Mensagem automática da DashCortes. Por segurança, não compartilhe este link com ninguém.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

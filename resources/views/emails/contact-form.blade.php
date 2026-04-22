<!DOCTYPE html>

<html>
<head>
    <meta charset="utf-8">
    <title>Email Notification</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; font-family:Arial, Helvetica, sans-serif;">

```
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f8; padding:30px 0;">
    <tr>
        <td align="center">
            
            <!-- Container -->
            <table width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.08);">
                
                <!-- Header -->
                <tr>
                    <td style="background-color:#1f2937; padding:28px; text-align:center;">
                        <h2 style="margin:0; color:#ffffff; font-size:22px; letter-spacing:0.5px;">
                            Pesan Baru Masuk
                        </h2>
                        <p style="margin:6px 0 0; color:#d1d5db; font-size:13px;">
                            Website DWJ Marketplace
                        </p>
                    </td>
                </tr>

                <!-- Content -->
                <tr>
                    <td style="padding:32px; color:#374151; font-size:14px; line-height:1.6;">
                        
                        <p style="margin-top:0;">
                            Anda menerima pesan baru melalui <strong>contact form</strong> website DWJ dengan detail berikut:
                        </p>

                        <!-- Data Table -->
                        <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;">
                            
                            <tr>
                                <td style="padding:10px 0; width:140px; color:#6b7280; font-weight:bold;">
                                    Nama
                                </td>
                                <td style="padding:10px 0;">
                                    {{ $data['name'] }}
                                </td>
                            </tr>

                            <tr>
                                <td style="padding:10px 0; color:#6b7280; font-weight:bold;">
                                    Email
                                </td>
                                <td style="padding:10px 0;">
                                    <a href="mailto:{{ $data['email'] }}" style="color:#2563eb; text-decoration:none;">
                                        {{ $data['email'] }}
                                    </a>
                                </td>
                            </tr>

                            <tr>
                                <td style="padding:10px 0; color:#6b7280; font-weight:bold;">
                                    No. Telepon
                                </td>
                                <td style="padding:10px 0;">
                                    <a href="tel:{{ $data['phone'] }}" style="color:#2563eb; text-decoration:none;">
                                        {{ $data['phone'] }}
                                    </a>
                                </td>
                            </tr>

                        </table>

                        <!-- Message -->
                        <div style="margin-top:25px;">
                            <p style="margin-bottom:8px; font-weight:bold; color:#6b7280;">
                                Pesan
                            </p>
                            <div style="background-color:#f9fafb; border-left:4px solid #2563eb; padding:15px; border-radius:4px; color:#374151;">
                                {{ $data['message'] }}
                            </div>
                        </div>

                        <!-- Action Note -->
                        <div style="margin-top:30px; background-color:#eff6ff; padding:15px; border-radius:6px;">
                            <p style="margin:0; font-size:13px; color:#1e40af;">
                                💡 <strong>Tindak Lanjut:</strong><br>
                                Anda dapat langsung membalas email ini atau menghubungi pengirim melalui nomor telepon di atas.
                            </p>
                        </div>

                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td style="background-color:#f9fafb; padding:18px; text-align:center; font-size:12px; color:#9ca3af;">
                        <p style="margin:0;">
                            Email ini dikirim secara otomatis dari sistem DWJ Marketplace
                        </p>
                        <p style="margin:6px 0 0;">
                            &copy; {{ date('Y') }} DWJ Marketplace. All rights reserved.
                        </p>
                    </td>
                </tr>

            </table>
            <!-- End Container -->

        </td>
    </tr>
</table>
```

</body>
</html>

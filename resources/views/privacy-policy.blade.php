<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $setting->title_en ?: 'Privacy Policy' }}</title>
    <style>
        body { margin: 0; padding: 24px 16px; font-family: Tahoma, Arial, sans-serif; line-height: 1.8; color: #222; background: #fff; }
        .container { max-width: 820px; margin: 0 auto; }
        h1 { font-size: 26px; margin-top: 0; }
        hr { margin: 48px 0; border: 0; border-top: 1px solid #ddd; }
        .ar { direction: rtl; text-align: right; }
        .en { direction: ltr; text-align: left; }
    </style>
</head>
<body>
<div class="container">

    <div class="ar">
        <h1>{{ $setting->title_ar }}</h1>
        <div>{!! nl2br(e($setting->content_ar)) !!}</div>
    </div>

    <hr>

    <div class="en">
        <h1>{{ $setting->title_en }}</h1>
        <div>{!! nl2br(e($setting->content_en)) !!}</div>
    </div>

</div>
</body>
</html>

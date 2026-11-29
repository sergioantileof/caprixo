<!-- Site Title-->
<title>{{$title}} - {{ config('app.name', 'Laravel') }}</title>
<meta name="format-detection" content="telephone=no">
<meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta charset="utf-8">
<link rel="icon" href="{{asset('assets/images/favicon.ico')}}" type="image/x-icon">
<!-- Stylesheets-->
<link rel="stylesheet" type="text/css" href="//fonts.googleapis.com/css?family=Changa+One:400,400i%7CGrand+Hotel%7CLato:300,400,400italic,700">
<link rel="stylesheet" href="{{asset('assets/css/bootstrap.css')}}">
<link rel="stylesheet" href="{{asset('assets/css/fonts.css')}}">
<link rel="stylesheet" href="{{asset('assets/css/style.css')}}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
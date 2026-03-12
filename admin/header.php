<?ob_start();?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Bootstrap Admin</title>
    <meta name="description" content="">
    <meta name="author" content="">
    <meta content="IE=edge,chrome=1" http-equiv="X-UA-Compatible">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="lib/bootstrap/css/bootstrap.css">
    <link rel="stylesheet" type="text/css" href="lib/font-awesome-4.6.3/css/font-awesome.css">
    <link rel="stylesheet" type="text/css" href="stylesheets/theme.css">
    <link rel="stylesheet" type="text/css" href="stylesheets/premium.css">
    <link rel="stylesheet" type="text/css" href="stylesheets/x.css">
    <script type="text/javascript" src="lib/jquery-1.11.1.min.js"></script>
    <script type="text/javascript">
        setInterval(function() {
            $.get('http://<?= $_SERVER['HTTP_HOST'] ?>/admin/ajax.php?get=course', function(data){
                price = JSON.parse(data);
                priceStr = price['btc']['buy'] + ' / ' + price['btc']['sell'];
                $('.ajax-btc').html(priceStr);
            })
        }, 1000);
    </script>
    <script type="text/javascript">
        $(function() {
            var uls = $('.sidebar-nav > ul > *').clone();
            uls.addClass('visible-xs');
            $('#main-menu').append(uls.clone());
        });
    </script>
</head>
<body class="theme-blue">
    <div class="navbar navbar-default" role="navigation">
        <div class="navbar-header">
            <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target=".navbar-collapse">
                <span class="sr-only">Toggle navigation</span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>
            <a class="navbar-brand" href="/admin/" style="color:#fff;">Huobi Robot</a>
        </div>
        <div class="navbar-collapse collapse" style="height: 1px;">
            <ul id="main-menu" class="nav navbar-nav navbar-right"></ul>
        </div>
    </div>
<?php include 'menu.php'; ?>
    <div class="content">
        <div class="header">
            <div class="stats">
                <p class="stat"><b>BTC:</b> <span class="label label-primary ajax-btc">-</span></p>
            </div>
            <h1 class="page-title">Dashboard</h1>
            <ul class="breadcrumb">
                <li><a href="/admin/">Home</a></li>
                <li class="active">Dashboard</li>
            </ul>
        </div>
        <div class="main-content">
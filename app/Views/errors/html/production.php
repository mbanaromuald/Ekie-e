<?php /** Page d'erreur affichée en production (remplace le « Whoops! » générique). Aucun détail technique n'est montré : la cause est dans writable/logs. */ ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Ekié-e</title>
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#F4F7FB;font-family:Arial,Helvetica,sans-serif;color:#0A1A33;text-align:center;padding:24px}
.box{max-width:440px}
h1{font-family:Georgia,serif;font-weight:400;color:#082F6B;font-size:30px;margin:0 0 12px}
p{color:#5B6678;line-height:1.55;margin:0 0 22px}
a,button{display:inline-block;margin:4px;padding:12px 22px;border-radius:999px;font-size:16px;font-weight:bold;text-decoration:none;border:2px solid #0B54BA;cursor:pointer}
.p{background:#0B54BA;color:#fff}.g{background:#fff;color:#0B54BA}
</style>
</head>
<body><div class="box">
<h1>Oups, un petit souci</h1>
<p>Nous n'avons pas pu terminer votre demande. Rien n'est perdu : réessayez dans un instant. Si le problème continue, revenez à l'accueil.<br><small>Something went wrong. Please try again in a moment.</small></p>
<button class="p" type="button" onclick="history.length>1?history.back():location.reload()">Réessayer</button>
<a class="g" href="/">Accueil</a>
</div></body>
</html>

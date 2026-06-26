<?php
$isLocked = !empty($remainingSeconds) && $remainingSeconds > 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-10">
<div class="max-w-md mx-auto bg-white p-6 rounded-xl shadow-md">
    <h2 class="text-2xl font-bold mb-4">Connexion</h2>

    <?php if (!empty($error)) : ?>
        <div class="text-red-600 mb-4">
            <?= xss($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($isLocked) : ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            Trop de tentatives échouées. Réessayez dans 
            <?= ceil($remainingSeconds / 60) ?> minute(s).
        </div>
    <?php endif; ?>
    <form method="POST">
        <input 
            class="w-full p-2 mb-3 border <?= $isLocked ? 'bg-gray-200 cursor-not-allowed' : '' ?>" 
            type="text" 
            name="username" 
            placeholder="Nom d'utilisateur" 
            required
            <?= $isLocked ? 'disabled' : '' ?>
        >

        <input 
            class="w-full p-2 mb-3 border <?= $isLocked ? 'bg-gray-200 cursor-not-allowed' : '' ?>" 
            type="password" 
            name="password" 
            placeholder="Mot de passe" 
            required
            <?= $isLocked ? 'disabled' : '' ?>
        >

        <button 
            class="bg-green-600 text-white px-4 py-2 rounded <?= $isLocked ? 'opacity-50 cursor-not-allowed' : '' ?>" 
            type="submit"
            <?= $isLocked ? 'disabled' : '' ?>
        >
            Se connecter
        </button>
    </form>
</div>
</body>
</html>

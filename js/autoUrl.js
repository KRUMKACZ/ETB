function autoUrl(fullUrlGame) {
    inputIdGame = document.getElementById("numberGame");
    inputUrlGame = document.getElementById("urlGame");

    urlGame = fullUrlGame.slice(0, fullUrlGame.lastIndexOf('/') + 1);
    idGame = fullUrlGame.slice(fullUrlGame.indexOf('=') + 1);

    inputUrlGame.value = urlGame;
    inputIdGame.value = idGame;

}
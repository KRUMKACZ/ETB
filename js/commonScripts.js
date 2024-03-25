$(document).on('click', '#startGame', function () {
    $.ajax({
        url: '../function/timeGameLog.php',
        cache: false,
        success: function (data) {
            location.href = '../template/tmp_parser.php';
        }
    });
});

$(document).on('click', '#endGame', function () {
    $.ajax({
        url: '../function/timeGameLog.php',
        cache: false,
        success: function (data) {
            location.href = '/';
        }
    });
});
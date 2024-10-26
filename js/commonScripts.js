$(document).on('click', '#startGame', function () {
    $.ajax({
        url: '../function/timeGameLog.php',
        cache: false,
        // success: function (data) {
        //    location.href = '../template/tmp_parser.php';
        // }
    });
});

$(document).on('click', '#endGame', function () {
    $.ajax({
        url: '../function/timeGameLog.php',
        cache: false,
        success: function (data) {
            location.href = '../template/tmp_index.php';
        }
    });
});

let nav = document.querySelector('.nav');
nav.addEventListener('click', function (e) {
    let mains = document.querySelectorAll('.nav-link');
    let target = e.target;
    Array.from(mains).forEach(main => {
        main.classList.remove('active');
    })
    target.classList.add('active');
});

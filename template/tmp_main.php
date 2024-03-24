<!DOCTYPE html>
<html>

<head>
    <title>Настройка робота</title>
    <link rel="icon" type="image/png" href="../image/ico.png" />

    <link rel="stylesheet" type="text/css" href="../css/form_main.css">

    <!-- Latest compiled and minified CSS -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">

    <!-- Optional theme -->
    <link rel="stylesheet" href="../css/news_style.css">

    <!-- Новый стиль -->
    <link rel="stylesheet" href="../css/bootstrap-theme.min.css">

    <!-- Latest compiled and minified JavaScript -->

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
    <script src="../js/autoUrl.js"></script>

    <script>
    $(document).on('click', '#timeLog', function() {
        $.ajax({
            url: '../function/timeGameLog.php',
            cache: false,
            success: function(data) {
                location.href = '../template/tmp_parser.php';
            }
        });
    });
    </script>

</head>

<body>
    <?php include_once 'define/header.php';?>

    <div></div>
    <div class="container">
        <div class="row">
            <form id="form" class="myform" name="selectConfig" method="post" action="../script/formHandler.php">
                <div class="row padding_input">
                    <div class="col-md-5">
                        <div class="col-sm">Логин</div>
                        <div class="col-sm">
                            <input class="inpit-main-form" name="login" type="text" maxlength="20" value="EnTeleBot"
                                required />
                        </div>
                    </div>
                    <div class="col-md-7">
                        - по умолчанию EnTeleBot
                    </div>
                </div>

                <div class="row padding_input">
                    <div class="col-md-5">
                        <div class="col-sm">Пароль</div>
                        <div class="col-sm">
                            <input class="inpit-main-form" name="password" type="password" maxlength="20" value=""
                                required />
                        </div>
                    </div>
                    <div class="col-sm">

                    </div>
                </div>

                <div class="row padding_input">
                    <div class="col-md-5">
                        <div class="col-sm">Сервер игры</div>
                        <div class="col-sm">
                            <input class="inpit-main-form" id="urlGame" name="serverGame" type="url" maxlength="60"
                                value="https://demo.en.cx/" onchange="autoUrl(this.value)" required />
                        </div>
                    </div>
                    <div class="col-sm">
                        - вставить полную ссылку на предстоящую игру.
                    </div>
                </div>

                <div class="row padding_input">
                    <div class="col-md-5">
                        <div class="col-sm">Номер игры</div>
                        <div class="col-sm">
                            <input class="inpit-main-form" id="numberGame" name="nomberGame" type="number"
                                maxlength="10" value="28507" required />
                        </div>
                    </div>
                    <div class="col-sm">
                        - 5 циферный номер в конце ссылки на игру
                    </div>
                </div>

                <div class="row padding_input">
                    <div class="col-md-5">
                        <div class="col-sm">Номер уровня</div>
                        <div class="col-sm">
                            <input class="inpit-main-form" style="width: 230px;" name="nomberLevel" type="number"
                                maxlength="3" value="0" required />
                        </div>
                    </div>
                    <div class="col-sm">
                        - 0 по умолчанию
                    </div>
                </div>

                <div class="row padding_input">
                    <div class="col-md-5">
                        <div class="col-sm">ID полевого чата Telegram</div>
                        <div class="col-sm">
                            <input class="inpit-main-form" style="width: 230px;" name="idСhat" type="number"
                                maxlength="3" value="-1001052555938" required />
                        </div>
                    </div>
                    <div class="col-md-7">
                        - определение по команде /chatId <br>
                        - по умолчанию ID тестового чата (-1001052555938)
                    </div>
                </div>

                <div class="row padding_input">
                    <div class="col-md-5">
                        <div class="col-sm">ID штабного чата Telegram</div>
                        <div class="col-sm">
                            <input class="inpit-main-form" style="width: 230px;" name="idСhatCore" type="number"
                                maxlength="3" value="-1001052555938" required />
                        </div>
                    </div>
                    <div class="col-sm">
                        - определение по команде /chatid <br>
                        - по умолчанию ID тестового чата (-1001052555938)
                    </div>
                </div>

                <div class="row padding_input">
                    <div class="col-md-5">
                        <div class="col-sm">Ключ доступа к боту</div>
                        <div class="col-sm">
                            <input class="inpit-main-form" style="width: 230px;" name="keyBot" type="text" required />
                        </div>
                    </div>
                </div>

                <div class="row padding_input">
                    <div class="col-md-5">
                        <div class="col-sm">ID команды в движке</div>
                        <div class="col-sm">
                            <input class="inpit-main-form" style="width: 230px;" name="teamId" type="number" required />
                        </div>
                    </div>
                </div>

                <div class="row bottom-main-form">
                    <div class="col-6">
                        <button class="submit" name="selectConfig" type="submit" value="">Сохранить</button>
                        <button class="submit" name="reset" type="reset" value="">Очистить</button>
                    </div>
                </div>

            </form>

            <div class="row padding_input">
                <div class="col-6">
                    <button class="submit submit_NgRok" name="submit"
                        onclick="location.href='../template/tmp_ngrok.php'" type="submit" value="">Установить
                        NgRok</button>
                    <button class="submit submitStat" name="submit"
                        onclick="location.href='../template/tmp_statistic.php'" type="submit" value="">Статистика работы
                        бота</button>
                </div>
            </div>

            <div class="row padding_input">
                <div class="col-6">
                    <button class="submit" name="submit" onclick="location.href='../template/tmp_questtools.php'"
                        type="submit" value="">Расчеты уровней</button>
                    <button class="submit" name="submit" onclick="window.open('../script/mirror.php', '_blank');"
                        type="submit" value="">Зеркало</button>
                </div>
            </div>

            <div class="row padding_input">
                <div class="col-6">
                    <button class="submit submit_rob" name="submit" onclick="location.href='../script/createCook.php'"
                        type="submit" value="">Создать cookes</button>
                    <button id="timeLog" class="submit submit_rob" name="timeLog" type="submit" value="">Запустить
                        робота</button>
                </div>
            </div>

            <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/template/define/footer.php';?>

        </div>
    </div>

</body>

</html>
  <a href="/" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-white text-decoration-none">
    <svg class="bi me-2" width="40" height="32" fill="currentColor">
      <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#bug-fill"></use>
    </svg>
    <span class="fs-4">EnTeleBot Localhost</span>
  </a>
  <hr>
  <ul id="nav" class="nav nav-pills flex-column mb-auto">
    <li class="nav-item">
      <a href="/template/tmp_setting-form.php" class="nav-link text-white active" aria-current="page">
        <svg class="bi me-2" width="16" height="16" fill="currentColor">
          <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#house-door"></use>
        </svg>
        Главная
      </a>
    </li>
    <li>
      <a href="/template/define/aut_logs.php" class="nav-link text-white">
        <svg class="bi me-2" width="16" height="16" fill="currentColor">
          <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#box-arrow-in-right"></use>
        </svg>
        Лог авторизаций
      </a>
    </li>
    <li>
      <a href="/template/tmp_ngrok.php" class="nav-link text-white">
        <svg class="bi me-2" width="16" height="16" fill="currentColor">
          <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#wrench"></use>
        </svg>
        Установить NgRok
      </a>
    </li>
    <li>
      <a href="/template/tmp_statistic.php" class="nav-link text-white">
        <svg class="bi me-2" width="16" height="16" fill="currentColor">
          <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#graph-up"></use>
        </svg>
        Статистика работы бота
      </a>
    </li>
    <li>
      <a href="/template/tmp_questtools.php" class="nav-link text-white">
        <svg class="bi me-2" width="16" height="16" fill="currentColor">
          <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#layout-wtf"></use>
        </svg>
        Расчеты уровней
      </a>
    </li>
    <li>
      <a href="/script/mirror.php" class="nav-link text-white" target="_blank" rel="noopener noreferrer">
        <svg class="bi me-2" width="16" height="16" fill="currentColor">
          <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#symmetry-vertical"></use>
        </svg>
        Зеркало
      </a>
    </li>
    <li>
      <a href="/script/createCook.php" class="nav-link text-white">
        <svg class="bi me-2" width="16" height="16" fill="currentColor">
          <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#cookie"></use>
        </svg>
        Создать cookie
      </a>
    </li>
    <li>
      <a href="/template/tmp_monitoring.php" id="startGame" class="nav-link text-white">
        <svg class="bi me-2" width="16" height="16" fill="currentColor">
          <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#cpu"></use>
        </svg>
        Запустить бота
      </a>
    </li>
    <li>
      <a href="/template/tmp_runner.php" id="startGame" class="nav-link text-white">
        <svg class="bi me-2" width="16" height="16" fill="currentColor">
          <use xlink:href="/libraries/bootstrap-icons-1.11.3/bootstrap-icons.svg#cpu"></use>
        </svg>
        Запустить бота test function
      </a>
    </li>
  </ul>

  <div id="copyright" class="copyright">
          © 2016 - 2025 ARENA.EN.CX <a href="/template/define/news.php"><?php echo $vEnTeleBot ?? '4.0.3'; ?></a>
  </div>

  <hr>
  <div class="dropdown">
    <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" id="dropdownUser1" data-bs-toggle="dropdown" aria-expanded="false">
      <img src="https://cdn.endata.cx/data/user/1/543/779/personal/a_f1JORG.png" alt="" width="32" height="32" class="rounded-circle me-2">
      <strong>EnTeleBot</strong>
    </a>
    <ul class="dropdown-menu dropdown-menu-dark text-small shadow" aria-labelledby="dropdownUser1">
      <li><a class="dropdown-item" href="#">Настройка</a></li>
      <li><a class="dropdown-item" href="#">Профиль</a></li>
      <li>
        <hr class="dropdown-divider">
      </li>
      <li><a class="dropdown-item" href="logout.php">Выйти</a></li>
    </ul>
  </div>

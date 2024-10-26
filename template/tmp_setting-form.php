<script src="../js/setting.form.js"></script>

<form id="settingForm" class="setting-form" name="selectConfig" method="post" action="">
  <div class="row padding_input">
    <div class="col-md-8">
      <div class="col-sm">Логин [по умолчанию EnTeleBot]</div>
      <div class="col-sm">
        <input class="inpit-main-form" name="login" type="text" maxlength="20" value="EnTeleBot" required />
      </div>
    </div>
  </div>

  <div class="row padding_input">
    <div class="col-md-8">
      <div class="col-sm">Пароль</div>
      <div class="col-sm">
        <input class="inpit-main-form" name="password" type="password" maxlength="20" value="Viruss1850" required />
      </div>
    </div>
  </div>

  <div class="row padding_input">
    <div class="col-md-8">
      <div class="col-sm">Сервер игры [вставить полную ссылку на предстоящую игру]</div>
      <div class="col-sm">
        <input class="inpit-main-form" id="urlGame" name="serverGame" type="url" maxlength="60" value="https://demo.en.cx/" onchange="autoUrl(this.value)" required />
      </div>
    </div>
  </div>

  <div class="row padding_input">
    <div class="col-md-8">
      <div class="col-sm">Номер игры</div>
      <div class="col-sm">
        <input class="inpit-main-form" id="numberGame" name="nomberGame" type="number" maxlength="10" value="28507" required />
      </div>
    </div>
  </div>

  <div class="row padding_input">
    <div class="col-md-8">
      <div class="col-sm">Номер уровня [0 по умолчанию]</div>
      <div class="col-sm">
        <input class="inpit-main-form" name="nomberLevel" type="number" maxlength="3" value="0" required />
      </div>
    </div>
  </div>

  <div class="row padding_input">
    <div class="col-md-8">
      <div class="col-sm">ID полевого чата Telegram [по умолчанию ID чата (-1001052555938)]</div>
      <div class="col-sm">
        <input class="inpit-main-form" name="idСhat" type="number" maxlength="3" value="-1001052555938" required />
      </div>
    </div>
  </div>

  <div class="row padding_input">
    <div class="col-md-8">
      <div class="col-sm">ID штабного чата Telegram</div>
      <div class="col-sm">
        <input class="inpit-main-form" name="idСhatCore" type="number" maxlength="3" value="-1001052555938" required />
      </div>
    </div>
  </div>

  <div class="row padding_input">
    <div class="col-md-8">
      <div class="col-sm">Ключ доступа к боту</div>
      <div class="col-sm">
        <input class="inpit-main-form" name="keyBot" type="text" value="13kApp" required />
      </div>
    </div>
  </div>

  <div class="row padding_input">
    <div class="col-md-8">
      <div class="col-sm">ID команды в движке</div>
      <div class="col-sm">
        <input class="inpit-main-form" name="teamId" type="number" value="000000" required />
      </div>
    </div>
  </div>

  <div class="row bottom-main-form">
    <div class="col-6">
      <button id="sendAjax" class="submit" name="selectConfig" type="submit" value="">Сохранить</button>
      <button class="submit" name="reset" type="reset" value="">Очистить</button>
    </div>
  </div>
</form>

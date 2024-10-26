// Получаем данные из полей формы

$(document).ready(function () {
  $("#sendAjax").click(
    function () {
      sendAjaxForm('settingForm', 'action_ajax_form.php');
      return false;
    }
  );
});

function sendAjaxForm(settingForm, url) {
  jQuery.ajax({
    url: '../script/setting-form.php',     // Url страницы (setting-form.php)
    type: "POST",                          // Метод отправки
    dataType: "html",                      // Формат данных
    data: jQuery("#" + settingForm).serialize(),  // Сеарилизуем объект
    success: function (response) {          // Данные отправлены успешно
      let answer = jQuery.parseJSON(response); // Декодируем ответ
      if (answer.msg == 'SUCCESS') {
        sweetSuccess();                    // Данные записаны в БД
      } else {
        sweetErrorKey();                   // Данные не отправлены
      }
    },
    error: function (response) {            // Данные не отправлены
      sweetErrorKey();
    }
  });
}
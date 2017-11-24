function sweet() {
swal({
  title: 'Error!',
  text: 'Do you want to continue',
  type: 'warning',
  confirmButtonText: 'Cool'
})

$(document).ready(function(){
      $(".submit").submit(function() {
            var form_data = $(this).serialize(); //собераем все данные из формы
            $.ajax({
            type: "POST", //Метод отправки
            url: "../script/form_handler.php", //путь до php фаила отправителя
            data: form_data,
            success: function (){
            }
          });
        
    });
}
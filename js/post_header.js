    function sweetError(){
      swal({
        title: 'Error',
        text: 'Data not recorded',
        type: 'error',
        confirmButtonText: 'Return to home page'
      }).then(function () {
        document.location.href = "http://newentelebot/";
      })
    }

    function sweetSuccess(){
      swal({
        title: 'Good job!',
        text: 'Data recorded',
        type: 'success',
        confirmButtonText: 'Return to home page'
      }).then(function () {
        document.location.href = "http://newentelebot/";
      })
    }
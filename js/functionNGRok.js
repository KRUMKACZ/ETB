  	function sweeterror(){
  		swal({
  			title: 'Error',
  			text: 'Webhook is not set :(',
  			type: 'error',
  			confirmButtonText: 'Return to NGRok installation'
  		}).then(function () {
  			document.location.href = "http://newentelebot/template/tmp_ngrok.php";
  		})
  	}

  	function sweetSuccess(){
  		swal({
  			title: 'Good job!',
  			text: 'Webhook is set',
  			type: 'success',
  			confirmButtonText: 'Return home page'
  		}).then(function () {
  			document.location.href = "http://newentelebot/";
  		})
  	}

  	function sweetSuccessTwo(){
  		swal({
  			title: 'Good job!',
  			text: 'Webhook is already set',
  			type: 'success',
  			confirmButtonText: 'Return home page'
  		}).then(function () {
  			document.location.href = "http://newentelebot/";
  		})
  	}
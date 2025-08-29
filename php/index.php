<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// index.php
include 'conexion_mysql.php';

// Consultar las imágenes guardadas en la base de datos (más recientes primero)
$query = "SELECT * FROM images ORDER BY uploaded_at DESC";
$result = mysqli_query($conn, $query);
$images = array();
while ($row = mysqli_fetch_assoc($result)) {
    $images[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Feliz cumpleaños Sergio</title>
  <!-- Bootstrap CSS (opcional, pero facilita el diseño responsive) -->
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <!-- FontAwesome para el ícono del botón -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
      /* Fondo degradado colorido para toda la página */
      body {
         background: rgb(63,94,251);
         background: radial-gradient(circle, rgba(63,94,251,1) 32%, rgba(59,75,74,1) 95%);
         font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
         margin: 0;
         padding: 0;
         overflow-x: hidden;
      }
      .container {
         max-width: 900px;
         margin: 0 auto;
         padding: 20px;
      }
      /* Estilo para el título */
      h1 {
         text-align: center;
         font-size: 3rem; /* letras grandes */
         margin-bottom: 30px;
         color: #fff; /* color de relleno */
         -webkit-text-stroke: 2px #000; /* contorno para navegadores WebKit */
         text-shadow: 2px 2px 4px rgba(0,0,0,0.7);
         position: relative;
         animation: slideIn 2s ease-out, float 3s infinite alternate;
      }
      @keyframes slideIn {
         from { opacity: 0; transform: translateX(-100%); }
         to { opacity: 1; transform: translateX(0); }
      }
      @keyframes float {
         from { top: 0; }
         to { top: 20px; }
      }
      .upload-form {
         text-align: center;
         margin-bottom: 30px;
      }
      /* Ocultamos el input file y diseñamos una etiqueta personalizada */
      .upload-form input[type="file"] {
         display: none;
      }
      .custom-file-upload {
         border: 1px solid #dbdbdb;
         display: inline-block;
         padding: 10px 20px;
         cursor: pointer;
         background-color: #3897f0;
         color: #fff;
         border-radius: 4px;
         font-weight: bold;
         transition: background-color 0.3s ease;
         font-size: 1.2rem;
         /* Efecto de contorno en el texto del botón */
         text-shadow: 1px 1px 0 #000, -1px -1px 0 #000, 1px -1px 0 #000, -1px 1px 0 #000;
      }
      .custom-file-upload:hover {
         background-color: #3180d5;
      }
      /* Estilos para la galería de imágenes */
      .gallery {
         display: flex;
         flex-wrap: wrap;
         gap: 10px;
         justify-content: center;
      }
      .gallery-item {
         width: calc(33.333% - 10px);
         margin-bottom: 10px;
         overflow: hidden;
         transition: transform 0.2s;
      }
      .gallery-item:hover {
         transform: scale(1.02);
      }
      .gallery-item img {
         width: 100%;
         height: auto; /* se adapta a la altura real de la imagen */
         display: block;
         border: 3px solid #fff; /* marco para la imagen */
         border-radius: 4px;
         box-shadow: 0 2px 5px rgba(0,0,0,0.3);
      }
      @media (max-width: 768px) {
         .gallery-item {
            width: calc(50% - 10px);
         }
      }
      @media (max-width: 480px) {
         .gallery-item {
            width: 100%;
         }
      }
      /* Estilos para el canvas de confeti */
      #confetti-canvas {
         position: fixed;
         top: 0;
         left: 0;
         width: 100%;
         height: 100%;
         pointer-events: none;
         z-index: 9999;
      }
      .wrapper{
    position: absolute;
    top:50%;
    left:50%;
    transform: translate(-50%, -50%);
    width: fit-content;
    height:auto;
}
button{
    width:200px;
    height:70px;
    background: linear-gradient(to left top, #c32c71 50%, #b33771 50%);
    border-style: none;
    color:#fff;
    font-size: 23px;
    letter-spacing: 3px;
    font-family: 'Lato';
    font-weight: 600;
    outline: none;
    cursor: pointer;
    position: relative;
    padding: 0px;
    overflow: hidden;
    transition: all .5s;
    box-shadow: 0px 1px 2px rgba(0,0,0,.2);
}
button span{
    position: absolute;
    display: block;
}
button span:nth-child(1){
    height: 3px;
    width:200px;
    top:0px;
    left:-200px;
    background: linear-gradient(to right, rgba(0,0,0,0), #f6e58d);
    border-top-right-radius: 1px;
    border-bottom-right-radius: 1px;
    animation: span1 2s linear infinite;
    animation-delay: 1s;
}

@keyframes span1{
    0%{
        left:-200px
    }
    100%{
        left:200px;
    }
}
button span:nth-child(2){
    height: 70px;
    width: 3px;
    top:-70px;
    right:0px;
    background: linear-gradient(to bottom, rgba(0,0,0,0), #f6e58d);
    border-bottom-left-radius: 1px;
    border-bottom-right-radius: 1px;
    animation: span2 2s linear infinite;
    animation-delay: 2s;
}
@keyframes span2{
    0%{
        top:-70px;
    }
    100%{
        top:70px;
    }
}
button span:nth-child(3){
    height:3px;
    width:200px;
    right:-200px;
    bottom: 0px;
    background: linear-gradient(to left, rgba(0,0,0,0), #f6e58d);
    border-top-left-radius: 1px;
    border-bottom-left-radius: 1px;
    animation: span3 2s linear infinite;
    animation-delay: 3s;
}
@keyframes span3{
    0%{
        right:-200px;
    }
    100%{
        right: 200px;
    }
}

button span:nth-child(4){
    height:70px;
    width:3px;
    bottom:-70px;
    left:0px;
    background: linear-gradient(to top, rgba(0,0,0,0), #f6e58d);
    border-top-right-radius: 1px;
    border-top-left-radius: 1px;
    animation: span4 2s linear infinite;
    animation-delay: 4s;
}
@keyframes span4{
    0%{
        bottom: -70px;
    }
    100%{
        bottom:70px;
    }
}

button:hover{
    transition: all .5s;
    transform: rotate(-3deg) scale(1.1);
    box-shadow: 0px 3px 5px rgba(0,0,0,.4);
}
button:hover span{
    animation-play-state: paused;
}




/*  footer   */
footer {
    background-color: #222;
    color: #fff;
    font-size: 14px;
    bottom: 0;
    position: fixed;
    left: 0;
    right: 0;
    text-align: center;
    z-index: 999;
}

footer p {
    margin: 10px 0;
    font-family: 'Lucida Sans', 'Lucida Sans Regular', 'Lucida  Grande', 'Lucida Sans Unicode', Geneva, Verdana, sans-serif;
}
footer .fa-heart{
    color: red;
}
footer .fa-dev{
    color: #fff;
}
footer .fa-twitter-square{
  color:#1da0f1;
}
footer .fa-instagram{
  color: #f0007c;
}
fotter .fa-linkedin{
  color:#0073b1;
}
footer .fa-codepen{
  color:#fff
}
footer a {
    color: #3c97bf;
    text-decoration: none;
  margin-right:5px;
}
.youtubeBtn{
    position: fixed;
    left: 50%;
  transform:translatex(-50%);
    bottom: 45px;
    cursor: pointer;
    transition: all .3s;
    vertical-align: middle;
    text-align: center;
    display: inline-block;
}
.youtubeBtn i{
   font-size:20px;
  float:left;
}
.youtubeBtn a{
    color:#ff0000;
    text-shadow: 0px 2px 5px rgba(0,0,0,.5);
    animation: youtubeAnim 1000ms linear infinite;
  float:right;
}
.youtubeBtn a:hover{
  color:#c9110f;
  transition:all .3s ease-in-out;
  text-shadow: none;
}
.youtubeBtn i:active{
  transform:scale(.9);
  transition:all .3s ease-in-out;
}
.youtubeBtn span{
    font-family: 'Lato';
    font-weight: bold;
    color: #fff;
    display: block;
    font-size: 12px;
    float: right;
    line-height: 20px;
    padding-left: 5px;
  
}

@keyframes youtubeAnim{
  0%,100%{
    color:#c9110f;
  }
  50%{
    color:#ff0000;
  }
}
  </style>
</head>
<body>
  <!-- Canvas para el efecto confeti -->
  <canvas id="confetti-canvas"></canvas>
  <div class="container">
    <h1>Feliz cumpleaños Sergio</h1>
    <div class="upload-form">
      <form action="upload.php" method="post" enctype="multipart/form-data">
         <!-- Se usa label para diseñar el botón -->
         <label for="file-upload" class="custom-file-upload">
             <i class="fas fa-cloud-upload-alt"></i> Subir imagen
         </label>
         <input id="file-upload" type="file" name="image" accept="image/*" onchange="this.form.submit()">
      </form>
    </div>
    <div class="gallery">
       <?php foreach ($images as $img): ?>
         <div class="gallery-item">
            <img src="<?php echo htmlspecialchars($img['image_path']); ?>" alt="Imagen subida">
         </div>
       <?php endforeach; ?>
    </div>
  </div>
  <!-- Bootstrap JS (opcional) -->
  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
  <!-- Canvas Confetti -->
  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
  <script>
      // Configuración para usar un canvas específico para el confeti
      const confettiCanvas = document.getElementById('confetti-canvas');
      const myConfetti = confetti.create(confettiCanvas, {
         resize: true, // se adapta al tamaño de la pantalla
         useWorker: true
      });
      
      // Función para lanzar confeti de forma continua cada cierto intervalo
      function launchConfetti() {
         myConfetti({
            particleCount: 5,
            angle: 60,
            spread: 55,
            origin: { x: 0 }
         });
         myConfetti({
            particleCount: 5,
            angle: 120,
            spread: 55,
            origin: { x: 1 }
         });
      }
      
      // Lanzar confeti cada 500 milisegundos
      setInterval(launchConfetti, 500);
  </script>
</body>
</html>

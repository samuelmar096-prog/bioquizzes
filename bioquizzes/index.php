<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bioquizzes | Next-Gen Learning</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark sticky-top animate__animated animate__fadeInDown">
        <div class="container">
            <a class="navbar-brand" href="#">BIO<span>QUIZZES</span></a>
            <div class="d-flex gap-2">
                <a href="contacto.php" class="btn btn-outline-light btn-sm">Contáctanos</a>
                <a href="login.php" class="btn btn-primary btn-sm">Iniciar Sesión</a>
            </div>
        </div>
    </nav>

    <header class="hero-section d-flex align-items-center">
        <div class="container text-left animate__animated animate__fadeInLeft">
            <h1 class="display-1 fw-bold">FÁCIL<br><span class="text-green">DE USAR</span></h1>
            <p class="lead mb-4">En Bioquizzes nos enfocamos en que nuestra página<br>sea lo más fácil posible de usar y entender para todo tipo de estudiantes y maestros.</p>
            <div class="d-flex gap-3">
                <a href="register.php" class="btn btn-primary btn-lg px-5">Comenzar Ahora</a>
                <a href="#info" class="btn btn-outline-green btn-lg px-5">Saber Más</a>
            </div>
        </div>
    </header>

    <main id="info" class="py-5 overflow-hidden">
        <div class="container">
            
            <div class="row align-items-center section-reveal mb-5 py-5">
                <div class="col-md-6 order-md-2">
                    <div class="info-content ps-md-5">
                        <div class="card-line"></div>
                        <h2 class="display-5 fw-bold mb-4">Simple acceso</h2>
                        <p class="lead text-secondary">En bioquizzes nos aseguramos de que el acceso a los exámenes y notas sea sencillo y directo para todos. Sin complicaciones, directo a lo que importa.</p>
                    </div>
                </div>
                <div class="col-md-6 order-md-1">
                    <img src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=1000" alt="Acceso Simple" class="img-fluid rounded shadow-lg img-hover-effect">
                </div>
            </div>

            <div class="row align-items-center section-reveal mb-5 py-5">
                <div class="col-md-6">
                    <div class="info-content pe-md-5 text-md-end">
                        <div class="card-line ms-md-auto"></div>
                        <h2 class="display-5 fw-bold mb-4">Nuestro objetivo</h2>
                        <p class="lead text-secondary">Facilitar el aprendizaje a través de herramientas accesibles y efectivas. Queremos que la tecnología sea un puente, no una barrera.</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <img src="https://unicla.edu.mx/wp-content/uploads/2024/05/Portada_Blog_2024_23_Mayo.webp" alt="Objetivo" class="img-fluid rounded shadow-lg img-hover-effect">
                </div>
            </div>

            <div class="row align-items-center section-reveal mb-5 py-5">
                <div class="col-md-6 order-md-2">
                    <div class="info-content ps-md-5">
                        <div class="card-line"></div>
                        <h2 class="display-5 fw-bold mb-4">Por qué usar bioquizzes</h2>
                        <p class="lead text-secondary">Ofrecemos una plataforma intuitiva, recursos de alta calidad y un enfoque centrado totalmente en la experiencia del estudiante moderno.</p>
                    </div>
                </div>
                <div class="col-md-6 order-md-1">
                    <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?q=80&w=1000" alt="Bioquizzes" class="img-fluid rounded shadow-lg img-hover-effect">
                </div>
            </div>

        </div>
    </main>

    <footer class="py-4 border-top border-secondary mt-5">
        <div class="container text-center text-secondary">
            <small>&copy; 2026 Bioquizzes - Todos los derechos reservados.</small>
        </div>
    </footer>

    <script>
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate__animated', 'animate__fadeInUp');
                }
            });
        });

        document.querySelectorAll('.section-reveal').forEach((el) => observer.observe(el));
    </script>
</body>
</html>
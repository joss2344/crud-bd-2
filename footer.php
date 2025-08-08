<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
<script src="https://unpkg.com/imask"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const phoneInputs = document.querySelectorAll('.phone-input-mask');
        phoneInputs.forEach(function(inputElement) {
            const maskOptions = {
                mask: '0000-0000'
            };
            IMask(inputElement, maskOptions);
        });

        const numericInputs = document.querySelectorAll('.numeric-mask');
        numericInputs.forEach(function(inputElement) {
            IMask(inputElement, {
                mask: /^[0-9]*$/
            });
        });
    });

    function confirmarBorrado(event, url) {
        event.preventDefault();
        Swal.fire({
            title: '¿Estás seguro?',
            text: "¡No podrás revertir esta acción!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, ¡bórralo!',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    }

    <?php
    if (isset($_SESSION['notificacion'])) {
        $notificacion = $_SESSION['notificacion'];
        echo "console.log('Notificación de sesión recibida (footer):', " . json_encode($notificacion) . ");"; 

        $toast_title = addslashes($notificacion['mensaje']);
        if ($notificacion['tipo'] === 'success') {
            $toast_title = '¡Cambios realizados!';
        } elseif ($notificacion['tipo'] === 'error') {
            $toast_title = 'Error en la operación';
        } elseif ($notificacion['tipo'] === 'info') {
            $toast_title = 'Información';
        }
        
        echo "Swal.fire({";
        echo "    toast: true,";
        echo "    position: 'top-end',";
        echo "    showConfirmButton: false,";
        echo "    timer: 3000,";
        echo "    timerProgressBar: true,";
        echo "    icon: '" . addslashes($notificacion['tipo']) . "',";
        echo "    title: '" . $toast_title . "',";
        // *** CAMBIO CLAVE AQUI: Forzar el estilo del título directamente ***
        echo "    customClass: {";
        echo "        title: 'swal2-title-custom-color'"; // Clase CSS personalizada para el título
        echo "    },";
        echo "    didOpen: (toast) => {";
        echo "        toast.addEventListener('mouseenter', Swal.stopTimer);";
        echo "        toast.addEventListener('mouseleave', Swal.resumeTimer);";
        echo "    }";
        echo "});";

        unset($_SESSION['notificacion']);
    }
    ?>
</script>
</body>
</html>
<script>
    // "Letra más grande" se aplica antes de pintar (ver resources/js/lib/letra.js).
    try {
        if (localStorage.getItem('cotiza-letra') === 'grande') {
            document.documentElement.classList.add('letra-grande');
        }
    } catch (e) {}
</script>

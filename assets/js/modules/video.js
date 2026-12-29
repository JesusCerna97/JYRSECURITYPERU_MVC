/*==================== VIDEO ====================*/
export function initVideo() {
    const videoFile = document.getElementById('video-file'),
        videoButton = document.getElementById('video-button'),
        videoIcon = document.getElementById('video-icon')

    function playPause() {
        if (videoFile.paused) {
            // Reproduce el video
            videoFile.play()
            // Se cambia el icono
            videoIcon.classList.add('ri-pause-line')
            videoIcon.classList.remove('ri-play-line')
        }
        else {
            // Pausar vídeo
            videoFile.pause();
            // Se cambia el icono
            videoIcon.classList.remove('ri-pause-line')
            videoIcon.classList.add('ri-play-line')

        }
    }
    videoButton.addEventListener('click', playPause)

    function finalVideo() {
        // Finaliza el video, cambio de icono
        videoIcon.classList.remove('ri-pause-line')
        videoIcon.classList.add('ri-play-line')
    }
    // Cuando termina el video
    videoFile.addEventListener('ended', finalVideo)
}

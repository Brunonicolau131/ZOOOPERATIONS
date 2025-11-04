const slides = document.querySelectorAll('.slide');
let index = 0;

function mudarSlide() {
    slides[index].classList.remove('active');
    index = (index + 1) % slides.length;
    slides[index].classList.add('active');
}

setInterval(mudarSlide, 5000); 

document.addEventListener("DOMContentLoaded", () => {
    const path = document.getElementById("pathRota");
    const zoo = document.getElementById("zoo");
    const comprimento = path.getTotalLength();

    let offset = comprimento;
    path.style.strokeDasharray = "5 15";
    path.style.strokeDashoffset = offset;

    function animarLinha() {
        offset -= 0.3; 
        if (offset < -comprimento) offset = comprimento; 
        path.style.strokeDashoffset = offset;
        requestAnimationFrame(animarLinha);
    }
    animarLinha();

    setInterval(() => {
        zoo.classList.add("treme");
        setTimeout(() => zoo.classList.remove("treme"), 300);
    }, 3000); 
});


const botao = document.querySelector('.buttonentrar');
  botao.addEventListener('click', () => {
    window.location.href = 'login.html';
  });
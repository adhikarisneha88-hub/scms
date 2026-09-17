document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.querySelector('.navbar-toggle');
    var links = document.querySelector('.navbar-links');
    if (toggle && links) {
        toggle.addEventListener('click', function () {
            links.classList.toggle('open');
        });
    }
});

function scmsOpenModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.add('open');
}

function scmsCloseModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove('open');
}

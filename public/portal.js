function editCustomer(button, id = '') {
    const dialog = document.querySelector('#customerForm');
    const fields = dialog.querySelector('form').elements;
    fields.id.value = id;
    fields.name.value = button?.dataset.name ?? '';
    fields.email.value = button?.dataset.email ?? '';
    fields.password.value = '';
    fields.password.required = !id;
    dialog.showModal();
}

function editVideo(button, id = '') {
    const dialog = document.querySelector('#videoForm');
    const fields = dialog.querySelector('form').elements;
    fields.id.value = id;
    fields.title.value = button?.dataset.title ?? '';
    fields.video.value = '';
    fields.video.required = !id;
    dialog.showModal();
}

for (const timer of document.querySelectorAll('[data-seconds]')) {
    const deadline = Date.now() + Number(timer.dataset.seconds) * 1000;
    const video = timer.closest('.card').querySelector('video');

    function update() {
        const left = Math.ceil((deadline - Date.now()) / 1000);
        if (left <= 0) {
            video.pause();
            video.removeAttribute('src');
            video.load();
            location.reload();
            return;
        }
        timer.textContent = 'Sisa ' + Math.floor(left / 60) + ' menit ' + left % 60 + ' detik';
    }

    update();
    setInterval(update, 1000);
    video.addEventListener('play', update);
}

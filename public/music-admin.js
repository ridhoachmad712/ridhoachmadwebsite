const form = document.querySelector('.music-config');
const {track, file, volume} = form.elements;
const titleField = form.elements.namedItem('title');
const preview = document.querySelector('#listen');
let objectUrl;
function refresh(changeTitle) {
    preview.pause();
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    const upload = file.files[0];
    if (upload) {
        objectUrl = URL.createObjectURL(upload);
        preview.src = objectUrl;
    } else if (track.value) {
        preview.src = '/music/' + track.value;
    } else {
        preview.removeAttribute('src');
    }
    preview.hidden = !upload && !track.value;
    if (changeTitle) {
        titleField.value = upload ? upload.name.replace(/\.[^.]+$/, '').slice(0,140) :
            track.value ? track.selectedOptions[0].text : '';
    }
}
function level() {
    preview.volume = volume.valueAsNumber / 100;
    document.querySelector('#level').value = volume.value + '%';
}
track.onchange = () => { file.value = ''; refresh(true); };
file.onchange = () => refresh(true);
volume.oninput = level;
refresh(false);
level();

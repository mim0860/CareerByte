
const character = document.getElementById("character");

if (character) {
    character.addEventListener("click", function () {
        character.classList.toggle("touched");
    });
}

/*==================== YEARS ====================*/
// Calcula la diferencia de años entre la fecha actual y la fecha de creación
function calculateExperienceYears(creationYear) {
    const currentYear = new Date().getFullYear();
    return currentYear - creationYear;
}

// Actualiza el contenido del elemento con el número de años de experiencia
export function initExperienceYears() {
    const creationYear = 2019;  // Cambia esto con el año de creación
    const yearsOfExperience = calculateExperienceYears(creationYear);
    const experienceNumberElement = document.getElementById('yearsOfExperience');
    experienceNumberElement.textContent = yearsOfExperience;
}

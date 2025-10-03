export class PasswordMatch {
  constructor(pass, confPass) {
    this.#init(pass, confPass);
  }

  #selectBrowserLanguage() {
    switch (navigator.language.split("-")[0]) {
      case "fr":
        return "Non concordance des mots de passe.";
      case "uk":
        return "Паролі не співпадають.";
      case "ru":
        return "Пароли не совпадают.";
      default:
        return "Passwords don't match.";
    }
  }

  #init(pass, confPass) {
    const password = document.querySelector(pass);
    const confirmPassword = document.querySelector(confPass);

    if (confirmPassword.value === password.value) {
      confirmPassword.setCustomValidity("");
    } else {
      confirmPassword.setCustomValidity(this.#selectBrowserLanguage());
    }
  }
}

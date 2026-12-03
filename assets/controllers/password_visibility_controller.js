import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input', 'button', 'icon'];

    toggle() {
        const showPassword = this.inputTarget.type === 'password';

        this.inputTarget.type = showPassword ? 'text' : 'password';
        this.buttonTarget.setAttribute('aria-pressed', String(showPassword));
        this.buttonTarget.setAttribute('aria-label', showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        this.buttonTarget.title = showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
        this.iconTarget.classList.toggle('bi-eye', !showPassword);
        this.iconTarget.classList.toggle('bi-eye-slash', showPassword);
    }
}

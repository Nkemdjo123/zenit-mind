import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['countdown'];

    static values = {
        seconds: Number,
    };

    connect() {
        if (this.secondsValue <= 0 || !this.hasCountdownTarget) {
            return;
        }

        this.deadline = Date.now() + this.secondsValue * 1000;

        this.updateCountdown();

        this.timer = window.setInterval(() => {
            this.updateCountdown();
        }, 1000);
    }

    disconnect() {
        window.clearInterval(this.timer);
    }

    updateCountdown() {
        const remaining = Math.max(
            0,
            Math.ceil((this.deadline - Date.now()) / 1000)
        );

        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;

        this.countdownTarget.textContent =
            `${minutes} min ${String(seconds).padStart(2, '0')} s`;

        if (remaining === 0) {
            window.clearInterval(this.timer);

            // Le serveur vérifie à nouveau le compteur.
            window.location.reload();
        }
    }
}
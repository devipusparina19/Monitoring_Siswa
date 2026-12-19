<style>
    .subject-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: .5rem;
    }
    .subject-option {
        display: flex;
        align-items: center;
        gap: .5rem;
        padding: .5rem .75rem;
        border: 1px solid var(--bs-border-color, #dee2e6);
        border-radius: .5rem;
        cursor: pointer;
        margin: 0;
    }
    .subject-option:has(input:checked) {
        border-color: var(--bs-primary, #0d6efd);
        background: rgba(13, 110, 253, .06);
    }
    .subject-option:has(input:disabled) {
        opacity: .5;
        cursor: not-allowed;
    }
    .subject-option input { margin: 0; }

    .hero-avatar {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--bs-primary, #0d6efd);
        background: rgba(13, 110, 253, .1);
        flex-shrink: 0;
    }
    .info-list { margin: 0; }
    .info-list > div {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        padding: .6rem 0;
        border-bottom: 1px solid var(--bs-border-color, #dee2e6);
    }
    .info-list > div:last-child { border-bottom: 0; }
    .info-list dt { font-weight: 500; color: var(--bs-secondary-color, #6c757d); }
    .info-list dd { margin: 0; text-align: right; overflow-wrap: anywhere; }
    .scroll-box { max-height: 360px; overflow-y: auto; }
    .locked-field {
        background: var(--bs-tertiary-bg, #f8f9fa);
        border: 1px solid var(--bs-border-color, #dee2e6);
        border-radius: .5rem;
        padding: .5rem .75rem;
        min-height: 38px;
    }
</style>
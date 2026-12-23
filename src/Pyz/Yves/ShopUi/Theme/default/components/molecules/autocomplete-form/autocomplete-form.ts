import Component from 'ShopUi/models/component';
import AjaxProvider from 'ShopUi/components/molecules/ajax-provider/ajax-provider';
import {
    EVENT_HIDE_OVERLAY,
    EVENT_SHOW_OVERLAY,
    OverlayEventDetail,
} from 'ShopUi/components/molecules/main-overlay/main-overlay';
import { debounce } from 'ShopUi/utils/timing/debounce';

export default class AutocompleteForm extends Component {
    protected ajaxProvider: AjaxProvider;
    protected inputElement: HTMLInputElement;
    protected hiddenInputElement: HTMLInputElement;
    protected suggestionsContainer: HTMLElement;
    protected cleanButton: HTMLButtonElement;
    protected eventShowOverlay: CustomEvent<OverlayEventDetail>;
    protected eventHideOverlay: CustomEvent<OverlayEventDetail>;
    protected selectModeItems: HTMLElement[] = [];
    protected activeSelectModeItem: HTMLElement | null = null;
    protected activeItemClassName = 'is-active';

    protected init(): void {
        this.ajaxProvider = <AjaxProvider>this.getElementsByClassName(`${this.jsName}__provider`)[0];
        this.suggestionsContainer = <HTMLElement>this.getElementsByClassName(`${this.jsName}__container`)[0];
        this.inputElement = <HTMLInputElement>this.getElementsByClassName(`${this.jsName}__input`)[0];
        this.hiddenInputElement = <HTMLInputElement>this.getElementsByClassName(`${this.jsName}__input-hidden`)[0];
        this.cleanButton = <HTMLButtonElement>this.getElementsByClassName(`${this.jsName}__clean-button`)[0];

        this.mapEvents();
    }

    protected mapEvents(): void {
        this.inputElement.addEventListener(
            'input',
            debounce(() => this.onInput(), this.debounceDelay),
        );
        this.inputElement.addEventListener(
            'blur',
            debounce(() => this.onBlur(), this.debounceDelay),
        );
        this.inputElement.addEventListener('focus', () => this.onFocus());

        if (this.showCleanButton) {
            this.cleanButton.addEventListener('click', () => this.onCleanButtonClick());
        }

        if (this.isSelectMode) {
            this.inputElement.addEventListener('input', () => this.setActiveSelectModeItem(null));
            this.inputElement.addEventListener('keydown', (event: KeyboardEvent) => this.onSelectModeKeyDown(event));
        }

        this.mapOverlayEvents();
    }

    protected onCleanButtonClick(): void {
        this.cleanFields();
    }

    protected onBlur(): void {
        this.toggleOverlay(false);
        this.hideSuggestions();
    }

    protected onFocus(): void {
        this.toggleOverlay(true);

        if (this.isSelectMode && !this.selectModeItems.length) {
            this.loadSuggestions();

            return;
        }

        if (this.inputValue.length >= this.minLetters) {
            this.showSuggestions();
        }
    }

    protected onInput(): void {
        if (this.inputValue.length >= this.minLetters) {
            this.loadSuggestions();

            return;
        }
        this.hideSuggestions();
    }

    protected mapOverlayEvents(): void {
        const overlayConfig: CustomEventInit<OverlayEventDetail> = {
            bubbles: true,
            detail: {
                id: this.name,
                zIndex: Number(getComputedStyle(this).zIndex) - 1,
            },
        };

        this.eventShowOverlay = new CustomEvent(EVENT_SHOW_OVERLAY, overlayConfig);
        this.eventHideOverlay = new CustomEvent(EVENT_HIDE_OVERLAY, overlayConfig);
    }

    protected toggleOverlay(isShown: boolean): void {
        this.dispatchEvent(isShown ? this.eventShowOverlay : this.eventHideOverlay);
        document.body.classList.toggle(this.bodyOverlayClassName, isShown);
    }

    protected showSuggestions(): void {
        this.suggestionsContainer.classList.remove('is-hidden');
    }

    protected hideSuggestions(): void {
        this.suggestionsContainer.classList.add('is-hidden');
    }

    async loadSuggestions(): Promise<void> {
        this.showSuggestions();
        this.ajaxProvider.queryParams.set(this.queryParamName, this.inputValue);

        await this.ajaxProvider.fetch();
        this.mapItemEvents();
    }

    protected mapItemEvents(): void {
        const items = Array.from(this.suggestionsContainer.getElementsByClassName(this.itemClassName));
        items.forEach((item: HTMLElement) => {
            item.addEventListener('click', (event: Event) => this.onItemClick(event));
        });

        if (this.isSelectMode) {
            this.selectModeItems = <HTMLElement[]>items;
            this.setActiveSelectModeItem(this.selectModeItems[0] ?? null);
        }
    }

    protected onSelectModeKeyDown(event: KeyboardEvent): void {
        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                this.moveActiveSelectModeItem(1);
                break;
            case 'ArrowUp':
                event.preventDefault();
                this.moveActiveSelectModeItem(-1);
                break;
            case 'Enter':
                event.preventDefault();
                this.chooseActiveSelectModeItem();
                break;
        }
    }

    protected moveActiveSelectModeItem(step: number): void {
        const count = this.selectModeItems.length;

        if (!count) {
            return;
        }

        this.showSuggestions();
        const index = this.selectModeItems.indexOf(this.activeSelectModeItem);
        this.setActiveSelectModeItem(this.selectModeItems[(index + step + count) % count]);
        this.activeSelectModeItem.scrollIntoView({ block: 'nearest' });
    }

    protected chooseActiveSelectModeItem(): void {
        if (!this.activeSelectModeItem || this.suggestionsContainer.classList.contains('is-hidden')) {
            return;
        }

        this.activeSelectModeItem.click();
        this.hideSuggestions();
        this.toggleOverlay(false);
    }

    protected setActiveSelectModeItem(item: HTMLElement | null): void {
        this.activeSelectModeItem?.classList.remove(this.activeItemClassName);
        item?.classList.add(this.activeItemClassName);
        this.activeSelectModeItem = item;
    }

    protected onItemClick(event: Event): void {
        const dataTarget = (<HTMLElement>event.target).closest<HTMLElement>(`[${this.valueDataAttribute}]`);
        if (!dataTarget) {
            return;
        }
        const data = dataTarget.getAttribute(this.valueDataAttribute);
        const text = dataTarget.getAttribute('data-label') ?? dataTarget.textContent.trim();

        this.setInputs(data, text);
    }

    setInputs(data: string, text: string): void {
        this.hiddenInputElement.value = data;
        this.inputElement.value = text;
    }

    cleanFields(): void {
        this.setInputs('', '');
    }

    protected get minLetters(): number {
        return Number(this.getAttribute('min-letters'));
    }

    protected get inputValue(): string {
        return this.inputElement.value.trim();
    }

    protected get queryParamName(): string {
        return this.getAttribute('query-param-name');
    }

    protected get valueDataAttribute(): string {
        return this.getAttribute('value-data-attribute');
    }

    protected get itemClassName(): string {
        return this.getAttribute('item-class-name');
    }

    protected get debounceDelay(): number {
        return Number(this.getAttribute('debounce-delay'));
    }

    protected get showCleanButton(): boolean {
        return this.hasAttribute('show-clean-button');
    }

    protected get isSelectMode(): boolean {
        return this.hasAttribute('select-mode');
    }

    protected get bodyOverlayClassName(): string {
        return this.getAttribute('body-overlay-class-name');
    }
}

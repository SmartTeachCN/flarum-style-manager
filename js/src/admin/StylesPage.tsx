import app from 'flarum/admin/app';
import ExtensionPage, { ExtensionPageAttrs } from 'flarum/admin/components/ExtensionPage';
import Button from 'flarum/common/components/Button';
import Dropdown from 'flarum/common/components/Dropdown';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import Switch from 'flarum/common/components/Switch';
import Icon from 'flarum/common/components/Icon';
import type RequestError from 'flarum/common/utils/RequestError';
import type Mithril from 'mithril';
import Sortable from 'sortablejs';
import EditStyleModal, { Style } from './EditStyleModal';
import ImportStylesModal from './ImportStylesModal';
import { text, trans } from './translate';

export interface Collection {
  revision: string;
  styles: Style[];
}

export default class StylesPage extends ExtensionPage {
  private collection?: Collection;
  private saving = false;
  private exporting: string | null = null;
  private stopTrackingDrag?: () => void;
  private savedAlert: number | null = null;

  oninit(vnode: Mithril.Vnode<ExtensionPageAttrs, this>) {
    super.oninit(vnode);
    if (this.extension && this.isEnabled()) this.load();
  }

  private async load() {
    this.loading = true;
    try {
      this.collection = await app.request<Collection>({ url: app.forum.attribute('apiUrl') + '/style-manager' });
    } finally {
      this.loading = false;
      m.redraw();
    }
  }

  content() {
    if (this.loading) return <LoadingIndicator />;
    if (!this.collection) {
      return (
        <div className="container">
          <Button className="Button" onclick={() => this.load()}>
            {trans('retry')}
          </Button>
        </div>
      );
    }

    const { styles } = this.collection;
    return (
      <div className="ExtensionPage-settings">
        <div className="container">
          <div className="Form">
            <div className="Form-group">
              <h3>{trans('order')}</h3>
              <p className="helpText">{trans(styles.length ? 'order_help' : 'empty')}</p>
              <div className="StyleManager-actions">
                <Button className="Button Button--primary" icon="fas fa-plus" disabled={this.saving} onclick={() => this.edit(styles.length)}>
                  {trans('create')}
                </Button>
                <Button className="Button" icon="fas fa-file-import" disabled={this.saving} onclick={() => this.importStyles()}>
                  {trans('import_title')}
                </Button>
                <Button
                  className="Button"
                  icon="fas fa-file-export"
                  disabled={this.saving || this.exporting !== null}
                  loading={this.exporting === 'all'}
                  onclick={() => this.exportStyles()}
                >
                  {trans('export_all')}
                </Button>
              </div>
            </div>
            <ol
              className="StyleManager-list Form-group"
              aria-label={text('order')}
              oncreate={({ dom }) => this.initSorting(dom as HTMLElement)}
              onremove={({ dom }) => {
                this.stopTrackingDrag?.();
                Sortable.get(dom as HTMLElement)?.destroy();
              }}
            >
              {styles.map((style, i) => this.styleRow(style, i))}
            </ol>
            <div className="Form-group">
              <label>{trans('recovery')}</label>
              <p className="helpText">{trans('recovery_help')}</p>
              <code>php flarum style-manager:disable</code>
            </div>
          </div>
        </div>
      </div>
    );
  }

  private styleRow(style: Style, index: number) {
    const name = { name: style.name };
    const more = text('more', name);

    return (
      <li>
        <span className="StyleManager-handle Button Button--link Button--icon" title={text('drag')}>
          <Icon name="fas fa-grip-vertical" className="Button-icon" />
        </span>
        <div className="StyleManager-info">
          <strong>{style.name}</strong>
          <div>
            <span className="helpText">
              {trans(style.target)}
              {style.note && ` · ${style.note}`}
            </span>
          </div>
        </div>
        <Switch state={style.enabled} disabled={this.saving} onchange={(enabled: boolean) => this.replace(index, { ...style, enabled })}>
          <span className="visually-hidden">{trans('enable_style', name)}</span>
        </Switch>
        <Button
          className="Button Button--link Button--icon"
          icon="fas fa-pencil-alt"
          aria-label={text('edit', name)}
          disabled={this.saving}
          onclick={() => this.edit(index)}
        />
        <Dropdown
          buttonClassName="Button Button--link Button--icon"
          menuClassName="Dropdown-menu--right"
          icon="fas fa-ellipsis-h"
          label={more}
          accessibleToggleLabel={more}
        >
          <Button icon="fas fa-arrow-up" disabled={this.saving || index === 0} onclick={() => this.move(index, index - 1)}>
            {trans('up')}
          </Button>
          <Button
            icon="fas fa-arrow-down"
            disabled={this.saving || index === this.collection!.styles.length - 1}
            onclick={() => this.move(index, index + 1)}
          >
            {trans('down')}
          </Button>
          <Button
            icon="fas fa-file-export"
            disabled={!style.id || this.saving || this.exporting !== null}
            loading={this.exporting === style.id}
            onclick={() => this.exportStyles(style.id)}
          >
            {trans('export_style')}
          </Button>
          <Button icon="fas fa-trash" disabled={this.saving} onclick={() => this.remove(index)}>
            {trans('delete')}
          </Button>
        </Dropdown>
      </li>
    );
  }

  private initSorting(list: HTMLElement) {
    const fallbackOffset = { x: 0, y: 0 };

    Sortable.create(list, {
      handle: '.StyleManager-handle',
      direction: 'vertical',
      forceFallback: true,
      fallbackOffset,
      onChoose: (event) => {
        // Sortable's direction controls swaps only. Cancel horizontal movement before it positions the preview.
        const { originalEvent } = event as Sortable.SortableEvent & { originalEvent: MouseEvent | TouchEvent };
        const startX = 'touches' in originalEvent ? originalEvent.touches[0].clientX : originalEvent.clientX;
        const move = originalEvent.type === 'pointerdown' ? 'pointermove' : 'touches' in originalEvent ? 'touchmove' : 'mousemove';
        const lockX = (e: MouseEvent | TouchEvent) => {
          fallbackOffset.x = startX - ('touches' in e ? e.touches[0].clientX : e.clientX);
        };
        document.addEventListener(move, lockX, true);
        this.stopTrackingDrag = () => document.removeEventListener(move, lockX, true);
      },
      onUnchoose: () => {
        this.stopTrackingDrag?.();
        this.stopTrackingDrag = undefined;
      },
      animation: 150,
      filter: () => this.saving || this.collection!.styles.length < 2,
      preventOnFilter: false,
      onEnd: ({ item, oldIndex, newIndex }) => {
        if (oldIndex === undefined || newIndex === undefined || oldIndex === newIndex) return;

        // Restore Mithril's DOM order before rendering the reordered array.
        item.remove();
        list.insertBefore(item, list.children.item(oldIndex));
        this.move(oldIndex, newIndex);
      },
    });
  }

  private edit(index: number) {
    app.modal.show(EditStyleModal, {
      style: this.collection!.styles[index],
      save: (draft: Style, onerror: (error: RequestError) => void) => this.replace(index, draft, onerror),
    });
  }

  private remove(index: number) {
    const { styles } = this.collection!;
    if (confirm(text('confirm_delete', { name: styles[index].name }))) this.save(styles.filter((_, i) => i !== index));
  }

  private move(from: number, to: number) {
    const styles = this.collection!.styles.slice();
    const [style] = styles.splice(from, 1);
    styles.splice(to, 0, style);
    this.save(styles);
    this.$('.StyleManager-list .Dropdown-toggle').eq(to).trigger('focus');
  }

  private replace(index: number, style: Style, onerror?: (error: RequestError) => void) {
    const styles = this.collection!.styles.slice();
    styles[index] = style;
    return this.save(styles, onerror);
  }

  private importStyles() {
    app.modal.show(ImportStylesModal, {
      collection: this.collection!,
      apply: (request: () => Promise<Collection>) => this.persist(request),
    });
  }

  private async exportStyles(id?: string) {
    if (this.exporting !== null) return;
    this.exporting = id || 'all';
    let data: object;
    try {
      data = await app.request<object>({
        url: app.forum.attribute('apiUrl') + '/style-manager/export',
        params: id ? { id } : {},
      });
    } catch {
      // Flarum displays request errors in the page alert area.
      return;
    } finally {
      this.exporting = null;
      m.redraw();
    }

    const url = URL.createObjectURL(new Blob([JSON.stringify(data, null, 2)], { type: 'application/json;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = 'style-manager' + (id ? '-' + id : '') + '.json';
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  private save(styles: Style[], errorHandler?: (error: RequestError) => void) {
    return this.persist(
      () =>
        app.request<Collection>({
          method: 'PUT',
          url: app.forum.attribute('apiUrl') + '/style-manager',
          body: { revision: this.collection!.revision, styles },
          errorHandler,
        }),
      styles
    );
  }

  private async persist(request: () => Promise<Collection>, styles?: Style[]) {
    if (this.saving) return false;
    this.saving = true;
    app.alerts.dismiss(this.savedAlert);
    const current = this.collection!;
    if (styles) this.collection = { revision: current.revision, styles };
    m.redraw();
    try {
      this.collection = await request();
    } catch {
      this.collection = current;
      return false;
    } finally {
      this.saving = false;
      m.redraw();
    }

    const affectsAdmin = (style: Style) => style.enabled && style.target !== 'forum';
    const previous = current.styles.filter(affectsAdmin);
    const next = this.collection.styles.filter(affectsAdmin);
    if (previous.length !== next.length || next.some((style, i) => style.source !== previous[i].source)) {
      window.location.reload();
    } else {
      this.savedAlert = app.alerts.show({ type: 'success' }, trans('saved'));
    }
    return true;
  }
}

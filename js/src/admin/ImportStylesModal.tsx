import app from 'flarum/admin/app';
import Button from 'flarum/common/components/Button';
import Checkbox from 'flarum/common/components/Checkbox';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import FormModal from 'flarum/common/components/FormModal';
import type { IInternalModalAttrs } from 'flarum/common/components/Modal';
import Select from 'flarum/common/components/Select';
import Switch from 'flarum/common/components/Switch';
import type RequestError from 'flarum/common/utils/RequestError';
import type Mithril from 'mithril';
import { text, trans } from './translate';
import type { Collection } from './StylesPage';

interface ImportAttrs extends IInternalModalAttrs {
  collection: Collection;
  apply: (request: () => Promise<Collection>) => Promise<boolean>;
}

type ImportMode = 'append' | 'replace';

export default class ImportStylesModal extends FormModal<ImportAttrs> {
  private document?: string;
  private filename?: string;
  private mode: ImportMode = 'append';
  private preserveEnabled = false;
  private confirmReplace = false;
  private preview?: Collection;
  private reading = false;
  private applying = false;
  private active = true;
  private fileToken = 0;
  private previewToken = 0;

  className() {
    return 'StyleManager-import-modal Modal--large';
  }

  title() {
    return trans('import_title');
  }

  content() {
    const offset = this.mode === 'append' ? this.attrs.collection.styles.length : 0;
    const incoming = this.preview?.styles.slice(offset);

    return (
      <div className="Modal-body">
        <p className="helpText">{trans('import_help')}</p>
        <p className="helpText StyleManager-import-warning">
          {trans('import_warning')} <code>php flarum style-manager:disable</code>
        </p>
        <div className="StyleManager-import-fields">
          <div className="Form-group">
            <label for="style-manager-import-file">{trans('import_file')}</label>
            <div className="StyleManager-file">
              <input
                id="style-manager-import-file"
                name="styles"
                className="visually-hidden"
                type="file"
                accept="application/json,.json"
                disabled={this.applying}
                onchange={(event: Event) => this.selectFile((event.target as HTMLInputElement).files?.[0])}
              />
              <label className="Button" for="style-manager-import-file">
                {trans('choose_file')}
              </label>
              <span title={this.filename}>{this.filename || trans('no_file')}</span>
            </div>
          </div>
          <div className="Form-group">
            <label for="style-manager-import-mode">{trans('import_mode')}</label>
            <Select
              id="style-manager-import-mode"
              value={this.mode}
              disabled={this.applying}
              options={{ append: trans('append'), replace: trans('replace') }}
              onchange={(mode: ImportMode) => {
                this.mode = mode;
                this.optionsChanged();
              }}
            />
          </div>
        </div>
        <Switch
          state={this.preserveEnabled}
          disabled={this.applying}
          onchange={(preserveEnabled: boolean) => {
            this.preserveEnabled = preserveEnabled;
            this.optionsChanged();
          }}
        >
          {trans('preserve_enabled')}
        </Switch>
        <p className="helpText">{trans('preserve_enabled_help')}</p>
        {this.mode === 'replace' && (
          <div className="StyleManager-import-confirm">
            <p className="helpText">{trans('replace_warning')}</p>
            <Checkbox
              state={this.confirmReplace}
              disabled={this.loading || !this.preview}
              onchange={(confirmed: boolean) => (this.confirmReplace = confirmed)}
            >
              {trans('confirm_replace')}
            </Checkbox>
          </div>
        )}
        <section className="StyleManager-import-preview" aria-label={text('preview')} aria-busy={this.loading}>
          <h4>{trans('preview')}</h4>
          {this.loading && !this.applying ? (
            <LoadingIndicator size="small" />
          ) : this.preview && incoming ? (
            <>
              <p className="helpText">{trans('import_summary', { incoming: incoming.length, total: this.preview.styles.length })}</p>
              {offset > 0 && <p className="helpText">{trans('append_preview_help', { count: offset })}</p>}
              {incoming.length ? (
                <ol className="StyleManager-import-list" start={offset + 1}>
                  {incoming.map((style, index) => (
                    <li>
                      <span className="StyleManager-import-position">{offset + index + 1}</span>
                      <div className="StyleManager-import-info">
                        <strong>{style.name}</strong>
                        <div className="helpText">
                          {trans(style.target)}
                          {style.note && ` · ${style.note}`}
                        </div>
                      </div>
                      <span className="StyleManager-import-status">{trans(style.enabled ? 'enabled_status' : 'disabled_status')}</span>
                    </li>
                  ))}
                </ol>
              ) : (
                <p className="helpText">{trans('import_empty')}</p>
              )}
            </>
          ) : (
            <p className="helpText">{trans('preview_empty')}</p>
          )}
        </section>
        <div className="StyleManager-import-actions">
          <Button type="button" className="Button" onclick={() => this.hide()} disabled={this.applying}>
            {trans('cancel')}
          </Button>
          <Button
            type="button"
            className="Button"
            icon="fas fa-sync"
            disabled={this.document === undefined || this.loading}
            onclick={() => this.requestPreview()}
          >
            {trans('preview_refresh')}
          </Button>
          <Button
            type="submit"
            className="Button Button--primary"
            loading={this.applying}
            disabled={this.loading || !this.preview || (this.mode === 'replace' && !this.confirmReplace)}
          >
            {trans('import_apply')}
          </Button>
        </div>
      </div>
    );
  }

  private async selectFile(file?: File) {
    const token = ++this.fileToken;
    this.filename = file?.name;
    this.invalidatePreview();
    this.document = undefined;
    this.reading = !!file;
    this.loading = this.reading;
    if (!file) return;

    try {
      const buffer = await file.arrayBuffer();
      if (!this.active || token !== this.fileToken) return;
      this.document = new TextDecoder('utf-8', { fatal: true }).decode(buffer);
    } catch {
      if (!this.active || token !== this.fileToken) return;
      this.alertAttrs = { type: 'error', content: trans('import_read_error') };
    }
    this.reading = false;
    if (this.document !== undefined) this.requestPreview();
    else this.loaded();
  }

  private invalidatePreview() {
    this.previewToken++;
    this.preview = undefined;
    this.alertAttrs = null;
    this.confirmReplace = false;
  }

  private optionsChanged() {
    this.invalidatePreview();
    if (!this.reading) this.requestPreview();
  }

  private request(dryRun: boolean, errorHandler: (error: RequestError) => void) {
    return app.request<Collection>({
      method: 'POST',
      url: app.forum.attribute('apiUrl') + '/style-manager/import',
      body: {
        revision: this.attrs.collection.revision,
        document: this.document,
        mode: this.mode,
        preserveEnabled: this.preserveEnabled,
        dryRun,
        confirmReplace: !dryRun && this.mode === 'replace' && this.confirmReplace,
      },
      errorHandler,
    });
  }

  private async requestPreview() {
    const token = ++this.previewToken;
    this.preview = undefined;
    this.alertAttrs = null;
    if (this.document === undefined) {
      this.loaded();
      return;
    }

    this.loading = true;
    m.redraw();
    try {
      const preview = await this.request(true, (error) => {
        if (this.active && token === this.previewToken) this.onerror(error);
      });
      if (this.active && token === this.previewToken) this.preview = preview;
    } catch {
      // The current request's error is rendered by Flarum's modal error handler.
    } finally {
      if (this.active && token === this.previewToken) this.loaded();
    }
  }

  async onsubmit(event: SubmitEvent) {
    event.preventDefault();
    if (this.loading || !this.preview || (this.mode === 'replace' && !this.confirmReplace)) return;

    this.loading = this.applying = true;
    this.alertAttrs = null;
    const saved = await this.attrs.apply(() =>
      this.request(false, (error) => {
        if (this.active) this.onerror(error);
        else if (error.alert) app.alerts.show(error.alert);
      })
    );
    this.applying = false;
    if (!this.active) return;
    if (saved) this.hide();
    else this.loaded();
  }

  onerror(error: RequestError) {
    this.preview = undefined;
    super.onerror(error);
  }

  onbeforeremove(vnode: Mithril.VnodeDOM<ImportAttrs, this>) {
    this.active = false;
    this.fileToken++;
    this.previewToken++;
    return super.onbeforeremove(vnode);
  }
}

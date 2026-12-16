import { redo, undo } from '@codemirror/commands';
import { openSearchPanel } from '@codemirror/search';
import { EditorView } from '@codemirror/view';
import app from 'flarum/admin/app';
import Button from 'flarum/common/components/Button';
import FormModal from 'flarum/common/components/FormModal';
import type { IInternalModalAttrs } from 'flarum/common/components/Modal';
import Select from 'flarum/common/components/Select';
import Switch from 'flarum/common/components/Switch';
import Tooltip from 'flarum/common/components/Tooltip';
import withAttr from 'flarum/common/utils/withAttr';
import type RequestError from 'flarum/common/utils/RequestError';
import type Mithril from 'mithril';
import { createLessEditor } from './lessEditor';
import { text, trans } from './translate';

export interface Style {
  id?: string;
  name: string;
  note: string;
  source: string;
  target: 'forum' | 'admin' | 'both';
  enabled: boolean;
}

interface EditAttrs extends IInternalModalAttrs {
  style?: Style;
  save: (draft: Style, onerror: (error: RequestError) => void) => Promise<boolean>;
}

export default class EditStyleModal extends FormModal<EditAttrs> {
  private draft!: Style;
  private editor?: EditorView;
  private hasCode = false;
  private fullscreen = false;
  private showHelp = false;
  private pendingError?: RequestError;

  oninit(vnode: Mithril.Vnode<EditAttrs, this>) {
    super.oninit(vnode);
    this.draft = this.attrs.style ? { ...this.attrs.style } : { name: '', note: '', source: '', target: 'forum', enabled: true };
    this.hasCode = !!this.draft.source.trim();
  }

  className() {
    return 'StyleManager-modal Modal--large';
  }

  title() {
    return trans(this.attrs.style ? 'edit_title' : 'create');
  }

  content() {
    const draft = this.draft;
    const update = (field: 'name' | 'note') => withAttr('value', (value: string) => (draft[field] = value));

    return (
      <div className="Modal-body" inert={this.loading}>
        <div className="StyleManager-fields">
          <div className="Form-group">
            <label for="style-name">{trans('name')}</label>
            <input id="style-name" name="name" className="FormControl" required value={draft.name} oninput={update('name')} />
          </div>
          <div className="Form-group">
            <label for="style-target">{trans('target')}</label>
            <Select
              id="style-target"
              value={draft.target}
              options={{ forum: trans('forum'), admin: trans('admin'), both: trans('both') }}
              onchange={(target: Style['target']) => (draft.target = target)}
            />
          </div>
          <div className="StyleManager-note">
            <label for="style-note">{trans('note')}</label>
            <input id="style-note" className="FormControl" value={draft.note} oninput={update('note')} />
          </div>
        </div>
        {draft.target !== 'forum' && (
          <p className="helpText">
            {trans('warning')} <code>php flarum style-manager:disable</code>
          </p>
        )}
        <div
          className="StyleManager-code"
          onkeydown={(event: KeyboardEvent & { redraw: boolean }) => {
            event.redraw = false;
            if (event.key === 'Escape') {
              const handledByEditor = event.defaultPrevented;
              // Core 2 uses CloseWatcher: cancelling keyup propagation alone cannot stop dismissal.
              event.preventDefault();
              if (this.fullscreen && !handledByEditor) {
                this.toggleFullscreen();
                event.redraw = true;
              }
            }
          }}
          onkeyup={(event: KeyboardEvent & { redraw: boolean }) => {
            // Retain the same behavior in browsers using Core's keyup fallback.
            event.redraw = false;
            if (event.key === 'Escape') event.stopPropagation();
          }}
        >
          <div className="StyleManager-toolbar">
            <strong id="style-source-label">{trans('source')}</strong>
            <span className="helpText">{trans('source_hint')}</span>
            {this.tool('help', 'question-circle', () => (this.showHelp = !this.showHelp), this.showHelp)}
            <div className="StyleManager-tools">
              {this.tool('undo', 'undo', () => this.run(undo))}
              {this.tool('redo', 'redo', () => this.run(redo))}
              {this.tool('search', 'search', () => openSearchPanel(this.editor!))}
              {this.tool(this.fullscreen ? 'exit_fullscreen' : 'fullscreen', this.fullscreen ? 'compress' : 'expand', () => this.toggleFullscreen())}
            </div>
          </div>
          {this.showHelp && <p className="helpText">{trans('source_help')}</p>}
          <div
            className="StyleManager-editor"
            oncreate={({ dom }) => {
              this.editor = createLessEditor(dom, draft.source, (valid) => {
                if (this.hasCode === valid) return;
                this.hasCode = valid;
                m.redraw();
              });
            }}
            onremove={() => {
              this.editor?.destroy();
              this.editor = undefined;
            }}
          />
        </div>
        <div className="Modal-footer">
          <Switch state={draft.enabled} onchange={(enabled: boolean) => (draft.enabled = enabled)}>
            {trans('enabled')}
          </Switch>
          <Button type="submit" className="Button Button--primary" loading={this.loading} disabled={!draft.name.trim() || !this.hasCode}>
            {app.translator.trans('core.admin.settings.submit_button')}
          </Button>
        </div>
      </div>
    );
  }

  private tool(label: string, icon: string, onclick: () => void, expanded?: boolean) {
    const title = text(label);
    return (
      <Tooltip text={title}>
        <Button className="Button Button--link Button--icon" icon={`fas fa-${icon}`} aria-label={title} aria-expanded={expanded} onclick={onclick} />
      </Tooltip>
    );
  }

  private run(command: (editor: EditorView) => boolean) {
    command(this.editor!);
    this.editor!.focus();
  }

  private toggleFullscreen() {
    this.fullscreen = !this.fullscreen;
    // Keep the modal's Mithril class attribute stable so Flarum retains its animation classes.
    this.element.classList.toggle('StyleManager-modal--fullscreen', this.fullscreen);
    this.editor!.requestMeasure();
    this.editor!.focus();
  }

  async onsubmit(event: SubmitEvent) {
    event.preventDefault();
    const name = this.draft.name.trim();
    if (this.loading || !this.editor || !name || !this.hasCode) return;

    this.loading = true;
    const source = this.editor.state.doc.toString();
    const saved = await this.attrs.save({ ...this.draft, name, source }, this.onerror.bind(this));
    if (!this.editor) return;
    if (saved) this.hide();
    else this.loaded();
  }

  onerror(error: RequestError) {
    this.pendingError = error;
    super.onerror(error);
  }

  onupdate(vnode: Mithril.VnodeDOM<EditAttrs, this>) {
    super.onupdate(vnode);
    if (!this.pendingError || this.loading) return;

    const error = this.pendingError;
    this.pendingError = undefined;
    const issue = error.response?.errors?.[0];
    const source = issue?.source as { pointer?: string } | undefined;
    if (source?.pointer === '/data/attributes/source' && this.editor) {
      const location = issue?.detail?.match(/(?:\bon line (\d+)(?:, column \d+)?|第 (\d+) 行(?:，第 \d+ 列)?)(?:\n|$)/i);
      const line = Number(location?.[1] || location?.[2]);
      const { doc } = this.editor.state;
      if (line >= 1 && line <= doc.lines) {
        const anchor = doc.line(line).from;
        this.editor.dispatch({ selection: { anchor }, effects: EditorView.scrollIntoView(anchor, { y: 'center' }) });
      }
      this.editor.focus();
    }
    this.element.querySelector('.Modal-alert')?.scrollIntoView({ block: 'nearest' });
  }
}

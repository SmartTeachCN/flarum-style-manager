import { autocompletion, closeBrackets, closeBracketsKeymap, completionKeymap } from '@codemirror/autocomplete';
import { defaultKeymap, history, historyKeymap } from '@codemirror/commands';
import { less } from '@codemirror/lang-less';
import { bracketMatching, foldGutter, foldKeymap, indentOnInput, syntaxHighlighting } from '@codemirror/language';
import { search, searchKeymap } from '@codemirror/search';
import { EditorState, type Text } from '@codemirror/state';
import { EditorView, highlightActiveLine, highlightActiveLineGutter, keymap, lineNumbers } from '@codemirror/view';
import { classHighlighter } from '@lezer/highlight';
import { text } from './translate';

function hasCode(doc: Text) {
  for (const chunk of doc.iter()) {
    if (/\S/.test(chunk)) return true;
  }
  return false;
}

export function createLessEditor(parent: Element, doc: string, onChange: (valid: boolean) => void) {
  return new EditorView({
    parent,
    doc,
    extensions: [
      less(),
      EditorState.phrases.of({
        Find: text('editor.find'),
        Replace: text('editor.replace_field'),
        next: text('editor.next'),
        previous: text('editor.previous'),
        all: text('editor.all'),
        'match case': text('editor.match_case'),
        regexp: text('editor.regexp'),
        'by word': text('editor.by_word'),
        replace: text('editor.replace'),
        'replace all': text('editor.replace_all'),
        close: text('editor.close'),
        'Go to line': text('editor.go_to_line'),
        go: text('editor.go'),
        'current match': text('editor.current_match'),
        'on line': text('editor.on_line'),
        'replaced match on line $': text('editor.replaced_one', { line: '$' }),
        'replaced $ matches': text('editor.replaced_many', { count: '$' }),
        'Fold line': text('editor.fold'),
        'Unfold line': text('editor.unfold'),
        'folded code': text('editor.folded_code'),
        unfold: text('editor.unfold'),
        'Folded lines': text('editor.folded_lines'),
        'Unfolded lines': text('editor.unfolded_lines'),
        to: text('editor.to'),
        Completions: text('editor.completions'),
        'Selection deleted': text('editor.selection_deleted'),
      }),
      syntaxHighlighting(classHighlighter),
      lineNumbers(),
      foldGutter(),
      highlightActiveLine(),
      highlightActiveLineGutter(),
      indentOnInput(),
      bracketMatching(),
      closeBrackets(),
      history(),
      search({ top: true }),
      autocompletion(),
      keymap.of([...closeBracketsKeymap, ...completionKeymap, ...defaultKeymap, ...searchKeymap, ...historyKeymap, ...foldKeymap]),
      EditorView.contentAttributes.of({ 'aria-labelledby': 'style-source-label', 'aria-required': 'true' }),
      EditorView.updateListener.of((update) => {
        if (update.docChanged) onChange(hasCode(update.state.doc));
      }),
    ],
  });
}

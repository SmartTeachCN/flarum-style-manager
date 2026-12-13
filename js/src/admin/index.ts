import app from 'flarum/admin/app';
import StylesPage from './StylesPage';
import { text } from './translate';

const id = 'smartteachcn-style-manager';

app.initializers.add(id, () => {
  const extension = app.data.extensions[id];
  extension.extra['flarum-extension'].title = text('title');
  extension.description = text('description');
  app.extensionData.for(id).registerPage(StylesPage);
});

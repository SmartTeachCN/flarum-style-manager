import app from 'flarum/admin/app';
import extractText from 'flarum/common/utils/extractText';

export const trans = (key: string, params = {}) => app.translator.trans('smartteachcn-style-manager.admin.' + key, params);
export const text = (key: string, params = {}) => extractText(trans(key, params));

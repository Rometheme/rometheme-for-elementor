import { createReduxStore, register, select } from '../wp';
import { reducer } from './reducer';
import * as actions from './actions';
import * as selectors from './selectors';
import * as resolvers from './resolvers';

export const STORE_NAME = 'rtmkit/store';

export const store = createReduxStore(STORE_NAME, { reducer, actions, selectors, resolvers });

if (!select(STORE_NAME)) {
  register(store);
}

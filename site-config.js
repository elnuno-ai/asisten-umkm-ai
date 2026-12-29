(function (global) {
  'use strict';

  var localHostnames = ['localhost', '127.0.0.1', '::1', '[::1]', ''];
  var hostname = (global.location && global.location.hostname) ? String(global.location.hostname).toLowerCase() : '';
  var isLocal = localHostnames.indexOf(hostname) !== -1 || (global.location && global.location.protocol === 'file:');

  global.BISNISASISTEN_CONFIG = {
    apiBaseUrl: isLocal ? 'api/' : 'https://api.bisnisasisten.com/',
    adminApiBaseUrl: isLocal ? 'api/admin/' : 'https://api.bisnisasisten.com/admin/'
  };
})(window);

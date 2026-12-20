/*
 * FSSForum 浏览器端加密。
 * AES-256-GCM 与 PBKDF2-HMAC-SHA256 优先使用 Web Crypto；HTTP 局域网没有
 * crypto.subtle 时退回随包附带的 @noble/ciphers + @noble/hashes（MIT）。
 * 服务端不持有安全频道的密钥，只保存密文。
 */
(function (global) {
  'use strict';

  var LIB = global.FSSCryptoLib || null;
  var subtle = global.crypto && global.crypto.subtle ? global.crypto.subtle : null;
  var STORE_PREFIX = 'fssforum-secure-key-';
  var FILE_MAGIC = 'FSSF1';
  var FILE_MAGIC_BYTES = new TextEncoder().encode(FILE_MAGIC);
  var keyCache = {};

  function bytesToBase64(bytes) {
    var out = '';
    var step = 0x8000;
    for (var i = 0; i < bytes.length; i += step) {
      out += String.fromCharCode.apply(null, bytes.subarray(i, Math.min(bytes.length, i + step)));
    }
    return global.btoa(out);
  }

  function base64ToBytes(text) {
    var raw = global.atob(String(text || ''));
    var out = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
  }

  function concatBytes(a, b) {
    var out = new Uint8Array(a.length + b.length);
    out.set(a, 0);
    out.set(b, a.length);
    return out;
  }

  function randomBytes(size) {
    var bytes = new Uint8Array(size);
    if (global.crypto && global.crypto.getRandomValues) {
      global.crypto.getRandomValues(bytes);
      return bytes;
    }
    if (LIB && LIB.randomBytes) {
      return LIB.randomBytes(size);
    }
    throw new Error('浏览器没有可用的安全随机数');
  }

  function hexToBytes(hex) {
    var text = String(hex || '').replace(/[^a-f0-9]/gi, '');
    if (text.length % 2) text = '0' + text;
    var out = new Uint8Array(text.length / 2);
    for (var i = 0; i < out.length; i++) out[i] = parseInt(text.substr(i * 2, 2), 16);
    return out;
  }

  function aad(kind, channelId) {
    return new TextEncoder().encode('FSSForum|' + kind + '|' + String(channelId));
  }

  function available() {
    return !!(subtle || LIB);
  }

  function deriveKey(password, saltHex, iterations) {
    var salt = hexToBytes(saltHex);
    var rounds = parseInt(iterations, 10) || 150000;
    var secret = new TextEncoder().encode(String(password || ''));
    if (!salt.length) return Promise.reject(new Error('频道缺少密钥盐'));
    if (subtle) {
      return subtle.importKey('raw', secret, 'PBKDF2', false, ['deriveBits']).then(function (base) {
        return subtle.deriveBits({ name: 'PBKDF2', salt: salt, iterations: rounds, hash: 'SHA-256' }, base, 256);
      }).then(function (bits) {
        return new Uint8Array(bits);
      });
    }
    if (LIB && LIB.pbkdf2Async) {
      return LIB.pbkdf2Async(LIB.sha256, secret, salt, { c: rounds, dkLen: 32 });
    }
    return Promise.reject(new Error('浏览器不支持加密'));
  }

  function readStored(channelId) {
    var id = String(channelId);
    if (keyCache[id]) return keyCache[id];
    var raw = '';
    // 只存当前标签页会话；刷新由页面脚本清掉，关闭标签页自然消失。
    try { raw = global.sessionStorage.getItem(STORE_PREFIX + id) || ''; } catch (e) {}
    if (raw) {
      try {
        keyCache[id] = base64ToBytes(raw);
        return keyCache[id];
      } catch (e) {}
    }
    return null;
  }

  function storeKey(channelId, keyBytes) {
    var id = String(channelId);
    keyCache[id] = keyBytes;
    var raw = bytesToBase64(keyBytes);
    try { global.sessionStorage.setItem(STORE_PREFIX + id, raw); } catch (e) {}
  }

  function clearKey(channelId) {
    var id = String(channelId);
    delete keyCache[id];
    try { global.localStorage.removeItem(STORE_PREFIX + id); } catch (e) {}
    try { global.sessionStorage.removeItem(STORE_PREFIX + id); } catch (e) {}
  }

  function hasKey(channelId) {
    return !!readStored(channelId);
  }

  function importKey(keyBytes) {
    if (!subtle) return Promise.resolve(null);
    return subtle.importKey('raw', keyBytes, { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt']);
  }

  function encryptBytes(keyBytes, plainBytes, additionalData) {
    var iv = randomBytes(12);
    if (subtle) {
      return importKey(keyBytes).then(function (key) {
        return subtle.encrypt({ name: 'AES-GCM', iv: iv, additionalData: additionalData, tagLength: 128 }, key, plainBytes);
      }).then(function (cipher) {
        return concatBytes(iv, new Uint8Array(cipher));
      });
    }
    if (LIB && LIB.gcm) {
      try {
        return Promise.resolve(concatBytes(iv, LIB.gcm(keyBytes, iv, additionalData).encrypt(plainBytes)));
      } catch (e) {
        return Promise.reject(e);
      }
    }
    return Promise.reject(new Error('浏览器不支持 AES-GCM'));
  }

  function decryptBytes(keyBytes, data, additionalData) {
    if (!data || data.length < 12 + 16) return Promise.reject(new Error('密文不完整'));
    var iv = data.subarray(0, 12);
    var cipher = data.subarray(12);
    if (subtle) {
      return importKey(keyBytes).then(function (key) {
        return subtle.decrypt({ name: 'AES-GCM', iv: iv, additionalData: additionalData, tagLength: 128 }, key, cipher);
      }).then(function (plain) {
        return new Uint8Array(plain);
      });
    }
    if (LIB && LIB.gcm) {
      try {
        return Promise.resolve(LIB.gcm(keyBytes, iv, additionalData).decrypt(cipher));
      } catch (e) {
        return Promise.reject(e);
      }
    }
    return Promise.reject(new Error('浏览器不支持 AES-GCM'));
  }

  function encryptText(keyBytes, text, channelId) {
    var plain = new TextEncoder().encode(String(text || ''));
    return encryptBytes(keyBytes, plain, aad('msg', channelId)).then(function (data) {
      return 'FSSG2:' + bytesToBase64(data);
    });
  }

  function decryptText(keyBytes, payload, channelId) {
    var text = String(payload || '');
    if (text.indexOf('FSSG2:') !== 0) return Promise.resolve(text);
    var data;
    try {
      data = base64ToBytes(text.slice(6));
    } catch (e) {
      return Promise.reject(new Error('消息密文损坏'));
    }
    return decryptBytes(keyBytes, data, aad('msg', channelId)).then(function (plain) {
      return new TextDecoder().decode(plain);
    });
  }

  function readFileBuffer(file, onProgress) {
    return new Promise(function (resolve, reject) {
      if (!file) {
        reject(new Error('没有文件'));
        return;
      }
      if (typeof file.arrayBuffer === 'function') {
        file.arrayBuffer().then(resolve, reject);
        return;
      }
      var reader = new FileReader();
      reader.onload = function () {
        if (onProgress) onProgress(1);
        resolve(reader.result);
      };
      reader.onerror = function () { reject(new Error('读取文件失败')); };
      if (onProgress) {
        reader.onprogress = function (ev) {
          if (ev.lengthComputable) onProgress(Math.min(0.99, ev.loaded / ev.total));
        };
      }
      reader.readAsArrayBuffer(file);
    });
  }

  function encryptFile(keyBytes, file, channelId, onProgress) {
    return readFileBuffer(file, onProgress).then(function (buffer) {
      if (onProgress) onProgress(0.99);
      return encryptBytes(keyBytes, new Uint8Array(buffer), aad('file', channelId));
    }).then(function (data) {
      return new Blob([FILE_MAGIC_BYTES, data], { type: 'application/octet-stream' });
    });
  }

  function decryptFile(keyBytes, buffer, channelId) {
    var bytes = new Uint8Array(buffer);
    if (bytes.length < FILE_MAGIC_BYTES.length + 28) {
      return Promise.reject(new Error('文件密文不完整'));
    }
    for (var i = 0; i < FILE_MAGIC_BYTES.length; i++) {
      if (bytes[i] !== FILE_MAGIC_BYTES[i]) return Promise.reject(new Error('不是 FSSForum 加密文件'));
    }
    return decryptBytes(keyBytes, bytes.subarray(FILE_MAGIC_BYTES.length), aad('file', channelId));
  }

  function isEncryptedText(payload) {
    return String(payload || '').indexOf('FSSG2:') === 0;
  }

  global.FSSCrypto = {
    available: available,
    deriveKey: deriveKey,
    hasKey: hasKey,
    getKey: readStored,
    storeKey: storeKey,
    clearKey: clearKey,
    encryptText: encryptText,
    decryptText: decryptText,
    encryptFile: encryptFile,
    decryptFile: decryptFile,
    isEncryptedText: isEncryptedText,
    bytesToBase64: bytesToBase64,
    base64ToBytes: base64ToBytes
  };
})(window);

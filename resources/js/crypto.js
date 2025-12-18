import nacl from 'tweetnacl';
import util from 'tweetnacl-util';

window.PelegramCrypto = {
    // 1. 生成随机 Salt
    generateSalt() {
        const salt = nacl.randomBytes(16);
        return util.encodeBase64(salt);
    },

    // 2. 计算登录 Hash (SHA-256) - 必须稳定
    async computeAuthHash(password, saltBase64) {
        const encoder = new TextEncoder();
        const data = encoder.encode(password + saltBase64);
        const hashBuffer = await window.crypto.subtle.digest('SHA-256', data);
        return Array.from(new Uint8Array(hashBuffer))
            .map(b => b.toString(16).padStart(2, '0'))
            .join('');
    },


    async encryptData(dataObj, derivedKey) {
        const str = JSON.stringify(dataObj);
        const iv = window.crypto.getRandomValues(new Uint8Array(12));
        const encoded = new TextEncoder().encode(str);

        const encrypted = await window.crypto.subtle.encrypt(
            {name: "AES-GCM", iv: iv},
            derivedKey,
            encoded
        );

        return window.util.encodeBase64(iv) + "|" + window.util.encodeBase64(new Uint8Array(encrypted));
    },

    // 解密任意数据
    async decryptData(encryptedStr, derivedKey) {
        if (!encryptedStr) return null;
        const parts = encryptedStr.split('|');
        const iv = window.util.decodeBase64(parts[0]);
        const ciphertext = window.util.decodeBase64(parts[1]);

        const decrypted = await window.crypto.subtle.decrypt(
            {name: "AES-GCM", iv: iv},
            derivedKey,
            ciphertext
        );

        const str = new TextDecoder().decode(decrypted);
        return JSON.parse(str);
    },

    // 3. 派生密钥 (PBKDF2)
    async deriveKey(password, saltBase64) {
        const enc = new TextEncoder();
        const passwordKey = await window.crypto.subtle.importKey(
            "raw",
            enc.encode(password),
            {name: "PBKDF2"},
            false,
            ["deriveBits", "deriveKey"]
        );
        const salt = util.decodeBase64(saltBase64);
        return await window.crypto.subtle.deriveKey(
            {name: "PBKDF2", salt: salt, iterations: 100000, hash: "SHA-256"},
            passwordKey,
            {name: "AES-GCM", length: 256},
            false,
            ["encrypt", "decrypt"]
        );
    },

    // 4. AES 加密
    async encryptPrivateKey(privateKeyUint8, derivedKey) {
        const iv = window.crypto.getRandomValues(new Uint8Array(12));
        const encrypted = await window.crypto.subtle.encrypt(
            {name: "AES-GCM", iv: iv},
            derivedKey,
            privateKeyUint8
        );
        return util.encodeBase64(iv) + "|" + util.encodeBase64(new Uint8Array(encrypted));
    },

    // 5. AES 解密
    async decryptPrivateKey(encryptedString, derivedKey) {
        if (!encryptedString || !encryptedString.includes('|')) throw new Error("Invalid format");
        const parts = encryptedString.split('|');
        const iv = util.decodeBase64(parts[0]);
        const ciphertext = util.decodeBase64(parts[1]);
        const decryptedBuffer = await window.crypto.subtle.decrypt(
            {name: "AES-GCM", iv: iv},
            derivedKey,
            ciphertext
        );
        return new Uint8Array(decryptedBuffer);
    }
};

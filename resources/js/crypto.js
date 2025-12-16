import nacl from 'tweetnacl';
import util from 'tweetnacl-util';
import bcrypt from 'bcryptjs';

// 封装成一个全局对象
window.GelegramCrypto = {
    // 1. 生成随机 Salt (用于注册)
    generateSalt() {
        const salt = nacl.randomBytes(16);
        return util.encodeBase64(salt);
    },

    // 2. 计算登录用的 Hash (发给服务器验证)
    // 算法: bcrypt(password)
    // 注意: 这里为了简单用了 bcrypt 同步方法，生产环境建议用 Web Worker 防止卡顿
    hashPassword(password) {
        return bcrypt.hashSync(password, 10);
    },

    // 3. 派生密钥 (PBKDF2) - 核心中的核心
    // 用途: 用 "密码" + "Salt" 算出一个 32字节的 Key，用来加密/解密私钥
    async deriveKey(password, saltBase64) {
        const enc = new TextEncoder();
        const passwordKey = await window.crypto.subtle.importKey(
            "raw",
            enc.encode(password),
            { name: "PBKDF2" },
            false,
            ["deriveBits", "deriveKey"]
        );

        // 将 Base64 Salt 转回 Uint8Array
        const salt = util.decodeBase64(saltBase64);

        return await window.crypto.subtle.deriveKey(
            {
                name: "PBKDF2",
                salt: salt,
                iterations: 100000, // 迭代10万次，累死黑客
                hash: "SHA-256"
            },
            passwordKey,
            { name: "AES-GCM", length: 256 },
            true, // 允许导出
            ["encrypt", "decrypt"]
        );
    },

    // 4. 加密私钥
    async encryptPrivateKey(privateKeyUint8, derivedKey) {
        const iv = window.crypto.getRandomValues(new Uint8Array(12)); // 随机 IV

        const encrypted = await window.crypto.subtle.encrypt(
            { name: "AES-GCM", iv: iv },
            derivedKey,
            privateKeyUint8
        );

        // 返回格式: IV (Base64) + "|" + 密文 (Base64)
        return util.encodeBase64(iv) + "|" + util.encodeBase64(new Uint8Array(encrypted));
    },

    // 5. 解密私钥
    async decryptPrivateKey(encryptedString, derivedKey) {
        const parts = encryptedString.split('|');
        if (parts.length !== 2) throw new Error("Invalid encrypted key format");

        const iv = util.decodeBase64(parts[0]);
        const ciphertext = util.decodeBase64(parts[1]);

        const decryptedBuffer = await window.crypto.subtle.decrypt(
            { name: "AES-GCM", iv: iv },
            derivedKey,
            ciphertext
        );

        return new Uint8Array(decryptedBuffer);
    }
};

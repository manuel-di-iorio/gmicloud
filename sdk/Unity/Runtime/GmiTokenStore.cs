using System;
using System.Globalization;
using System.IO;
using System.Security.Cryptography;
using System.Text;
using UnityEngine;

namespace GmiCloud
{
    /// <summary>
    /// Serializable session payload. JsonUtility writes these fields to JSON before
    /// the bytes are encrypted.
    /// </summary>
    [Serializable]
    public sealed class GmiTokenData
    {
        public string Token;
        public string Username;
        public string UserId;
    }

    /// <summary>
    /// Stores the player session as an AES-encrypted JSON file in
    /// Application.persistentDataPath. The key is derived from this device and
    /// application, so the file cannot be moved to another installation. This is
    /// comparable to GameMaker's ds_map_secure_save: it protects against casual
    /// file reading, not against a determined attacker with access to the device.
    /// </summary>
    public static class GmiTokenStore
    {
        private const string FileName = "gmi_player.dat";
        private const string KeyMaterialPrefix = "gmi-cloud-unity-token-store-v1";
        private const byte FormatVersion = 1;
        private const int AesKeySize = 32;
        private const int MacSize = 32;
        private const int IvSize = 16;
        private const int HeaderSize = 4 + 1 + IvSize;

        // "GMI1": identifies the file format before any decryption is attempted.
        private static readonly byte[] Magic = { 0x47, 0x4D, 0x49, 0x31 };

        public static string FilePath
        {
            get { return Path.Combine(Application.persistentDataPath, FileName); }
        }

        public static void Save(string token, string username, long userId)
        {
            try
            {
                var data = new GmiTokenData
                {
                    Token = token ?? string.Empty,
                    Username = username ?? string.Empty,
                    UserId = userId.ToString(CultureInfo.InvariantCulture)
                };
                var json = JsonUtility.ToJson(data);
                var payload = Encrypt(Encoding.UTF8.GetBytes(json));

                var path = FilePath;
                var directory = Path.GetDirectoryName(path);
                if (!string.IsNullOrEmpty(directory))
                {
                    Directory.CreateDirectory(directory);
                }
                File.WriteAllBytes(path, payload);
            }
            catch (Exception exception)
            {
                Debug.LogWarning("GMI Cloud: could not save the player session. " + exception.Message);
            }
        }

        public static bool Load(out string token, out string username, out long userId)
        {
            token = string.Empty;
            username = string.Empty;
            userId = 0;

            try
            {
                var path = FilePath;
                if (!File.Exists(path))
                {
                    return false;
                }

                var plain = Decrypt(File.ReadAllBytes(path));
                var data = JsonUtility.FromJson<GmiTokenData>(Encoding.UTF8.GetString(plain));
                if (data == null || string.IsNullOrEmpty(data.Token))
                {
                    return false;
                }

                token = data.Token;
                username = data.Username ?? string.Empty;
                long.TryParse(data.UserId ?? "0", NumberStyles.Integer, CultureInfo.InvariantCulture, out userId);
                return true;
            }
            catch (Exception)
            {
                // Missing, corrupt, tampered or device-bound file: require a new login.
                return false;
            }
        }

        public static void Clear()
        {
            try
            {
                var path = FilePath;
                if (File.Exists(path))
                {
                    File.Delete(path);
                }
            }
            catch (Exception exception)
            {
                Debug.LogWarning("GMI Cloud: could not clear the player session. " + exception.Message);
            }
        }

        private static byte[] Encrypt(byte[] plain)
        {
            byte[] aesKey;
            byte[] macKey;
            DeriveKeys(out aesKey, out macKey);

            var iv = new byte[IvSize];
            using (var random = RandomNumberGenerator.Create())
            {
                random.GetBytes(iv);
            }

            byte[] cipher;
            using (var aes = Aes.Create())
            {
                aes.KeySize = 256;
                aes.Mode = CipherMode.CBC;
                aes.Padding = PaddingMode.PKCS7;
                aes.Key = aesKey;
                aes.IV = iv;
                using (var encryptor = aes.CreateEncryptor())
                {
                    cipher = encryptor.TransformFinalBlock(plain, 0, plain.Length);
                }
            }

            // Authenticate the header, IV and ciphertext with encrypt-then-MAC.
            var authenticated = new byte[HeaderSize + cipher.Length];
            Buffer.BlockCopy(Magic, 0, authenticated, 0, Magic.Length);
            authenticated[Magic.Length] = FormatVersion;
            Buffer.BlockCopy(iv, 0, authenticated, Magic.Length + 1, IvSize);
            Buffer.BlockCopy(cipher, 0, authenticated, HeaderSize, cipher.Length);

            byte[] mac;
            using (var hmac = new HMACSHA256(macKey))
            {
                mac = hmac.ComputeHash(authenticated);
            }

            var payload = new byte[authenticated.Length + MacSize];
            Buffer.BlockCopy(authenticated, 0, payload, 0, authenticated.Length);
            Buffer.BlockCopy(mac, 0, payload, authenticated.Length, MacSize);
            return payload;
        }

        private static byte[] Decrypt(byte[] payload)
        {
            if (payload == null || payload.Length < HeaderSize + MacSize + 1)
            {
                throw new CryptographicException("Invalid save file.");
            }

            for (var index = 0; index < Magic.Length; index++)
            {
                if (payload[index] != Magic[index])
                {
                    throw new CryptographicException("Invalid save file.");
                }
            }
            if (payload[Magic.Length] != FormatVersion)
            {
                throw new CryptographicException("Unsupported save version.");
            }

            var macOffset = payload.Length - MacSize;
            byte[] aesKey;
            byte[] macKey;
            DeriveKeys(out aesKey, out macKey);

            byte[] expectedMac;
            using (var hmac = new HMACSHA256(macKey))
            {
                expectedMac = hmac.ComputeHash(payload, 0, macOffset);
            }
            if (!FixedTimeEquals(payload, macOffset, expectedMac))
            {
                throw new CryptographicException("Save integrity check failed.");
            }

            var iv = new byte[IvSize];
            Buffer.BlockCopy(payload, Magic.Length + 1, iv, 0, IvSize);
            var cipher = new byte[macOffset - HeaderSize];
            Buffer.BlockCopy(payload, HeaderSize, cipher, 0, cipher.Length);

            using (var aes = Aes.Create())
            {
                aes.KeySize = 256;
                aes.Mode = CipherMode.CBC;
                aes.Padding = PaddingMode.PKCS7;
                aes.Key = aesKey;
                aes.IV = iv;
                using (var decryptor = aes.CreateDecryptor())
                {
                    return decryptor.TransformFinalBlock(cipher, 0, cipher.Length);
                }
            }
        }

        private static void DeriveKeys(out byte[] aesKey, out byte[] macKey)
        {
            var device = SystemInfo.deviceUniqueIdentifier;
            if (string.IsNullOrEmpty(device) ||
                string.Equals(device, SystemInfo.unsupportedIdentifier, StringComparison.Ordinal))
            {
                // WebGL and a few players do not expose a hardware identifier.
                device = SystemInfo.deviceName + "|" + SystemInfo.operatingSystem + "|" +
                         Application.persistentDataPath;
            }

            var material = KeyMaterialPrefix + "|" + Application.identifier + "|" + device;
            byte[] digest;
            using (var sha = SHA512.Create())
            {
                digest = sha.ComputeHash(Encoding.UTF8.GetBytes(material));
            }

            aesKey = new byte[AesKeySize];
            macKey = new byte[MacSize];
            Buffer.BlockCopy(digest, 0, aesKey, 0, AesKeySize);
            Buffer.BlockCopy(digest, AesKeySize, macKey, 0, MacSize);
        }

        private static bool FixedTimeEquals(byte[] buffer, int offset, byte[] expected)
        {
            if (buffer == null || expected == null || offset < 0 ||
                buffer.Length - offset < expected.Length)
            {
                return false;
            }

            var difference = 0;
            for (var index = 0; index < expected.Length; index++)
            {
                difference |= buffer[offset + index] ^ expected[index];
            }
            return difference == 0;
        }
    }
}

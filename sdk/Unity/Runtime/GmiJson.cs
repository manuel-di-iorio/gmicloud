using System;
using System.Collections;
using System.Collections.Generic;
using System.Globalization;
using System.Text;

namespace GmiCloud
{
    /// <summary>Minimal JSON reader/writer used for API responses (no Unity dependency).</summary>
    public static class GmiJson
    {
        public static object Parse(string json)
        {
            if (string.IsNullOrEmpty(json))
            {
                return null;
            }
            return new Parser(json).ParseValue();
        }

        public static Dictionary<string, object> ParseObject(string json)
        {
            return Parse(json) as Dictionary<string, object>;
        }

        public static string Serialize(object value)
        {
            var builder = new StringBuilder();
            WriteValue(builder, value);
            return builder.ToString();
        }

        private static void WriteValue(StringBuilder builder, object value)
        {
            if (value == null)
            {
                builder.Append("null");
                return;
            }

            if (value is string text)
            {
                WriteString(builder, text);
                return;
            }

            if (value is bool flag)
            {
                builder.Append(flag ? "true" : "false");
                return;
            }

            if (value is IDictionary<string, object> dictionary)
            {
                builder.Append('{');
                var first = true;
                foreach (var pair in dictionary)
                {
                    if (!first) builder.Append(',');
                    first = false;
                    WriteString(builder, pair.Key);
                    builder.Append(':');
                    WriteValue(builder, pair.Value);
                }
                builder.Append('}');
                return;
            }

            if (value is IDictionary legacyDictionary)
            {
                builder.Append('{');
                var first = true;
                foreach (DictionaryEntry pair in legacyDictionary)
                {
                    if (!first) builder.Append(',');
                    first = false;
                    WriteString(builder, Convert.ToString(pair.Key, CultureInfo.InvariantCulture));
                    builder.Append(':');
                    WriteValue(builder, pair.Value);
                }
                builder.Append('}');
                return;
            }

            if (value is IEnumerable enumerable)
            {
                builder.Append('[');
                var first = true;
                foreach (var item in enumerable)
                {
                    if (!first) builder.Append(',');
                    first = false;
                    WriteValue(builder, item);
                }
                builder.Append(']');
                return;
            }

            if (value is float || value is double || value is decimal)
            {
                builder.Append(Convert.ToString(value, CultureInfo.InvariantCulture));
                return;
            }

            if (value is sbyte || value is byte || value is short || value is ushort ||
                value is int || value is uint || value is long || value is ulong)
            {
                builder.Append(Convert.ToString(value, CultureInfo.InvariantCulture));
                return;
            }

            WriteString(builder, value.ToString());
        }

        private static void WriteString(StringBuilder builder, string text)
        {
            builder.Append('"');
            foreach (var character in text)
            {
                switch (character)
                {
                    case '"': builder.Append("\\\""); break;
                    case '\\': builder.Append("\\\\"); break;
                    case '\b': builder.Append("\\b"); break;
                    case '\f': builder.Append("\\f"); break;
                    case '\n': builder.Append("\\n"); break;
                    case '\r': builder.Append("\\r"); break;
                    case '\t': builder.Append("\\t"); break;
                    default:
                        if (character < 32)
                        {
                            builder.Append("\\u").Append(((int)character).ToString("x4", CultureInfo.InvariantCulture));
                        }
                        else
                        {
                            builder.Append(character);
                        }
                        break;
                }
            }
            builder.Append('"');
        }

        private sealed class Parser
        {
            private readonly string _text;
            private int _index;

            public Parser(string text)
            {
                _text = text;
                _index = 0;
            }

            public object ParseValue()
            {
                SkipWhitespace();
                if (_index >= _text.Length)
                {
                    throw new FormatException("Unexpected end of JSON.");
                }

                var character = _text[_index];
                switch (character)
                {
                    case '{': return ParseObjectValue();
                    case '[': return ParseArray();
                    case '"': return ParseString();
                    case 't': Expect("true"); return true;
                    case 'f': Expect("false"); return false;
                    case 'n': Expect("null"); return null;
                    default: return ParseNumber();
                }
            }

            private Dictionary<string, object> ParseObjectValue()
            {
                var result = new Dictionary<string, object>();
                _index++; // {
                SkipWhitespace();
                if (Peek() == '}')
                {
                    _index++;
                    return result;
                }

                while (true)
                {
                    SkipWhitespace();
                    var key = ParseString();
                    SkipWhitespace();
                    if (Peek() != ':')
                    {
                        throw new FormatException("Expected ':' in JSON object.");
                    }
                    _index++;
                    result[key] = ParseValue();
                    SkipWhitespace();
                    var next = Peek();
                    _index++;
                    if (next == '}') return result;
                    if (next != ',') throw new FormatException("Expected ',' or '}' in JSON object.");
                }
            }

            private List<object> ParseArray()
            {
                var result = new List<object>();
                _index++; // [
                SkipWhitespace();
                if (Peek() == ']')
                {
                    _index++;
                    return result;
                }

                while (true)
                {
                    result.Add(ParseValue());
                    SkipWhitespace();
                    var next = Peek();
                    _index++;
                    if (next == ']') return result;
                    if (next != ',') throw new FormatException("Expected ',' or ']' in JSON array.");
                }
            }

            private string ParseString()
            {
                if (Peek() != '"')
                {
                    throw new FormatException("Expected a JSON string.");
                }
                _index++;
                var builder = new StringBuilder();

                while (_index < _text.Length)
                {
                    var character = _text[_index++];
                    if (character == '"')
                    {
                        return builder.ToString();
                    }
                    if (character != '\\')
                    {
                        builder.Append(character);
                        continue;
                    }

                    var escape = _text[_index++];
                    switch (escape)
                    {
                        case '"': builder.Append('"'); break;
                        case '\\': builder.Append('\\'); break;
                        case '/': builder.Append('/'); break;
                        case 'b': builder.Append('\b'); break;
                        case 'f': builder.Append('\f'); break;
                        case 'n': builder.Append('\n'); break;
                        case 'r': builder.Append('\r'); break;
                        case 't': builder.Append('\t'); break;
                        case 'u':
                            builder.Append((char)int.Parse(_text.Substring(_index, 4), NumberStyles.HexNumber, CultureInfo.InvariantCulture));
                            _index += 4;
                            break;
                        default: throw new FormatException("Invalid JSON escape.");
                    }
                }
                throw new FormatException("Unterminated JSON string.");
            }

            private object ParseNumber()
            {
                var start = _index;
                while (_index < _text.Length && "-+0123456789.eE".IndexOf(_text[_index]) >= 0)
                {
                    _index++;
                }
                var token = _text.Substring(start, _index - start);
                if (token.IndexOf('.') < 0 && token.IndexOf('e') < 0 && token.IndexOf('E') < 0 &&
                    long.TryParse(token, NumberStyles.Integer, CultureInfo.InvariantCulture, out var integer))
                {
                    return integer;
                }
                return double.Parse(token, NumberStyles.Float, CultureInfo.InvariantCulture);
            }

            private void Expect(string token)
            {
                if (_index + token.Length > _text.Length ||
                    string.CompareOrdinal(_text, _index, token, 0, token.Length) != 0)
                {
                    throw new FormatException("Invalid JSON token.");
                }
                _index += token.Length;
            }

            private char Peek()
            {
                return _index < _text.Length ? _text[_index] : '\0';
            }

            private void SkipWhitespace()
            {
                while (_index < _text.Length && char.IsWhiteSpace(_text[_index]))
                {
                    _index++;
                }
            }
        }
    }
}

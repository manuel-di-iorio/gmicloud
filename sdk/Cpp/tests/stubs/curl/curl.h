#pragma once

#include <cstddef>

using CURL = void;
using CURLcode = int;
using CURLoption = int;
using CURLINFO = int;
using curl_write_callback = std::size_t (*)(char*, std::size_t, std::size_t, void*);

struct curl_slist {
    char* data;
    curl_slist* next;
};

constexpr CURLcode CURLE_OK = 0;
constexpr long CURL_GLOBAL_DEFAULT = 3;
constexpr CURLoption CURLOPT_URL = 10002;
constexpr CURLoption CURLOPT_WRITEFUNCTION = 20011;
constexpr CURLoption CURLOPT_WRITEDATA = 10001;
constexpr CURLoption CURLOPT_HTTPHEADER = 10023;
constexpr CURLoption CURLOPT_CUSTOMREQUEST = 10036;
constexpr CURLoption CURLOPT_POSTFIELDS = 10015;
constexpr CURLoption CURLOPT_POSTFIELDSIZE = 60;
constexpr CURLoption CURLOPT_TIMEOUT = 13;
constexpr CURLoption CURLOPT_NOSIGNAL = 99;
constexpr CURLoption CURLOPT_FOLLOWLOCATION = 52;
constexpr CURLINFO CURLINFO_RESPONSE_CODE = 0x200002;

extern "C" {
CURLcode curl_global_init(long flags);
void curl_global_cleanup();
CURL* curl_easy_init();
void curl_easy_cleanup(CURL* handle);
void curl_easy_reset(CURL* handle);
CURLcode curl_easy_setopt(CURL* handle, CURLoption option, ...);
CURLcode curl_easy_perform(CURL* handle);
CURLcode curl_easy_getinfo(CURL* handle, CURLINFO info, ...);
const char* curl_easy_strerror(CURLcode code);
curl_slist* curl_slist_append(curl_slist* list, const char* value);
void curl_slist_free_all(curl_slist* list);
}

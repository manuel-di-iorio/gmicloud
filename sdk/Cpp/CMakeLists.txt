cmake_minimum_required(VERSION 3.16)
project(gmi_cloud VERSION 1.0.0 LANGUAGES CXX)

set(CMAKE_CXX_STANDARD 17)
set(CMAKE_CXX_STANDARD_REQUIRED ON)

add_library(gmi_cloud src/protocol.cpp)
target_include_directories(gmi_cloud PUBLIC ${CMAKE_CURRENT_SOURCE_DIR}/include)
target_compile_features(gmi_cloud PUBLIC cxx_std_17)

option(GMI_BUILD_CLIENT "Build the libcurl HTTP client" ON)
if(GMI_BUILD_CLIENT)
  find_package(CURL)
  if(CURL_FOUND)
    add_library(gmi_cloud_http src/client.cpp)
    target_link_libraries(gmi_cloud_http PUBLIC gmi_cloud CURL::libcurl)
    target_include_directories(gmi_cloud_http PUBLIC
      ${CMAKE_CURRENT_SOURCE_DIR}/include
      ${CMAKE_CURRENT_SOURCE_DIR}/third_party)
  else()
    message(WARNING "libcurl not found: gmi_cloud_http will not be built")
  endif()
endif()

include(CTest)
if(BUILD_TESTING)
  add_executable(gmi_protocol_test tests/protocol_test.cpp)
  target_link_libraries(gmi_protocol_test PRIVATE gmi_cloud)
  add_test(NAME protocol COMMAND gmi_protocol_test)
endif()

install(TARGETS gmi_cloud ARCHIVE DESTINATION lib LIBRARY DESTINATION lib)
if(TARGET gmi_cloud_http)
  install(TARGETS gmi_cloud_http ARCHIVE DESTINATION lib LIBRARY DESTINATION lib)
endif()
install(DIRECTORY include/ DESTINATION include)
install(DIRECTORY third_party/ DESTINATION include)

# Web-Based Screen Recorder

A small, dependency-free screen recorder that runs in the browser. It can capture a screen, application window, or browser tab; optionally include system audio and a microphone; preview the shared screen; and export the result as a WebM or MP4 file when the browser supports it.

The application can be used entirely in the browser. A PHP endpoint is also included for optionally saving finished recordings on the server.

## Features

- Screen, window, or browser-tab capture
- Optional system-audio capture
- Optional microphone capture and audio mixing
- Live recording preview
- Browser download after recording
- Optional automatic upload through `save.php`
- Configurable recording filename
- No JavaScript packages or build process

## Requirements

- A modern browser with the Screen Capture and MediaRecorder APIs (a current Chromium-based browser or Firefox is recommended)
- A secure context: use HTTPS in production; `localhost` is accepted for local development
- PHP 7.4 or newer if server-side saving is required
- Permission to capture the selected display and, when enabled, the microphone

System-audio availability depends on the browser, operating system, and the type of surface being shared. For example, a browser may offer tab audio but not audio from an entire screen.

## Project structure

```text
.
|-- index.html   # User interface and browser recording logic
|-- save.php     # Optional recording upload endpoint
`-- README.md    # Project documentation
```

## Run locally

Because the page attempts to upload completed recordings to `/save.php`, the simplest local setup is PHP's built-in web server:

```bash
php -S localhost:8000
```

Open <http://localhost:8000> in a supported browser.

If PHP is unavailable and server-side saving is not needed, serve `index.html` with any local static web server. The recording can still be downloaded using **Download Clip**; the automatic upload will report that the server is unavailable.

## Record a screen

1. Optionally enable **Include Microphone**.
2. Leave **Ask to Share System Audio** enabled if system or tab audio is needed.
3. Optionally enter a filename. The application adds a timestamp and the correct extension.
4. Select **Start Recording**.
5. In the browser prompt, choose a screen, window, or tab and grant the requested permissions.
6. Select **Stop** when finished.
7. Use **Download Clip** to save the recording locally.

After recording stops, the page also posts the clip to `/save.php`. If that succeeds, the status displays the server filename. A failed upload does not prevent the browser download.

## Recording format

The application selects the first format supported by the browser in this order:

1. WebM with VP9 and Opus
2. WebM with VP8 and Opus
3. WebM
4. MP4

WebM is the usual output. To create an MP4 copy with FFmpeg, use:

```bash
ffmpeg -i recording.webm -c:v libx264 -c:a aac recording.mp4
```

## Server-side saving

`save.php` receives a multipart form upload in the `file` field. By default, it saves recordings beside the PHP script and adds a numeric suffix when a filename already exists.

For production, store recordings in a dedicated directory. In `save.php`, replace:

```php
$targetDir = __DIR__ . DIRECTORY_SEPARATOR;
```

with:

```php
$targetDir = __DIR__ . '/recordings/';
```

Ensure the web-server process can write to that directory. PHP's `upload_max_filesize` and `post_max_size` settings must also be large enough for the expected recordings; these limits are applied before the endpoint's approximately 1.5 GB application limit.

## Production and security notes

The included endpoint is suitable as a simple starting point, but it should not be exposed publicly without additional controls. Before production use:

- Require authentication and authorization for uploads.
- Add CSRF protection and request-rate limits.
- Reject unapproved MIME types instead of merely checking them.
- Store uploads outside the public web root, or configure the upload directory so files cannot be executed.
- Set storage quotas and periodically remove recordings that are no longer needed.
- Serve the site over HTTPS.
- Review local privacy and consent requirements before recording people, calls, or sensitive information.

## Troubleshooting

### Screen capture is unavailable

Open the application through HTTPS or `localhost`, use a supported browser, and confirm that screen-recording permission is enabled in the operating system.

### No system audio is recorded

Keep **Ask to Share System Audio** enabled and select the audio-sharing option in the browser's picker. If it is not offered, try sharing a browser tab or use a different supported browser/operating system combination.

### The recording downloads but is not saved on the server

Confirm that `save.php` is available at `/save.php`, the destination directory is writable, PHP file uploads are enabled, and the relevant PHP size limits allow the request.

### The file will not play in another application

Some media players do not support WebM or its selected codec. Open the file in a modern browser or convert it to MP4 using FFmpeg.

## How it works

The page uses `navigator.mediaDevices.getDisplayMedia()` for display capture and, when requested, `getUserMedia()` for the microphone. An `AudioContext` combines microphone and display audio. `MediaRecorder` encodes the combined stream into chunks, which are assembled into a `Blob` when recording stops. The blob becomes both a local download and the file posted to the PHP endpoint.

## License

No license file is currently included. Add one before distributing or accepting external contributions.

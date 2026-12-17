import asyncio
import base64
import io
import json
import random
import socket
import mss
import pyautogui
import websockets
from PIL import Image, ImageDraw

pyautogui.FAILSAFE = False
pyautogui.PAUSE = 0

WS_PORT = 8765
PIN = str(random.randint(1000, 9999))


def get_local_ip():
    try:
        s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
        s.connect(("8.8.8.8", 80))
        ip = s.getsockname()[0]
        s.close()
        return ip
    except Exception:
        return socket.gethostbyname(socket.gethostname())

def draw_cursor(img, x, y, scale=1.4):
    """Menggambar pointer panah di posisi (x, y) pada gambar."""
    draw = ImageDraw.Draw(img)
    shape = [(0, 0), (0, 17), (4, 13), (7, 20), (10, 19), (7, 12), (12, 12)]
    points = [(x + px * scale, y + py * scale) for px, py in shape]
    draw.polygon(points, fill=(255, 255, 255), outline=(0, 0, 0))


async def stream_screen(websocket, state):
    with mss.mss() as sct:
        monitor = sct.monitors[1]
        while state["authenticated"]:
            try:
                raw = sct.grab(monitor)
                img = Image.frombytes("RGB", raw.size, raw.bgra, "raw", "BGRX")
                target_w = 960
                ratio = target_w / float(img.width)
                target_h = int(img.height * ratio)
                img = img.resize((target_w, target_h), Image.Resampling.BILINEAR)

                cur_x, cur_y = pyautogui.position()
                cx = (cur_x - monitor["left"]) * ratio
                cy = (cur_y - monitor["top"]) * ratio
                draw_cursor(img, cx, cy)

                buf = io.BytesIO()
                img.save(buf, format="JPEG", quality=state["quality"], optimize=True)
                encoded = base64.b64encode(buf.getvalue()).decode("ascii")

                await websocket.send(json.dumps({"type": "frame", "image": encoded}))
                await asyncio.sleep(0.08)
            except websockets.exceptions.ConnectionClosed:
                break
            except Exception:
                await asyncio.sleep(0.2)


async def client_handler(websocket, *args):
    state = {"authenticated": False, "quality": 55}
    stream_task = None

    try:
        async for message in websocket:
            data = json.loads(message)
            msg_type = data.get("type")

            if msg_type == "auth":
                if str(data.get("pin", "")).strip() == PIN:
                    state["authenticated"] = True
                    await websocket.send(json.dumps({"type": "auth_ok"}))
                    if stream_task is None or stream_task.done():
                        stream_task = asyncio.create_task(stream_screen(websocket, state))
                else:
                    await websocket.send(json.dumps({"type": "auth_fail"}))
                continue

            if not state["authenticated"]:
                continue

            if msg_type == "move":
                dx = float(data.get("dx", 0))
                dy = float(data.get("dy", 0))
                pyautogui.moveRel(dx, dy, _pause=False)
            elif msg_type == "click":
                btn = data.get("button", "left")
                if btn == "double":
                    pyautogui.doubleClick()
                else:
                    pyautogui.click(button=btn)
            elif msg_type == "scroll":
                dy = int(data.get("dy", 0))
                pyautogui.scroll(dy)
            elif msg_type == "text":
                text = str(data.get("value", ""))
                if text:
                    pyautogui.write(text, interval=0.01)
            elif msg_type == "key":
                key = str(data.get("key", ""))
                if key == "alttab":
                    pyautogui.hotkey("alt", "tab")
                elif key:
                    pyautogui.press(key)
            elif msg_type == "quality":
                q = int(data.get("value", 55))
                state["quality"] = max(20, min(85, q))
    except websockets.exceptions.ConnectionClosed:
        pass
    finally:
        state["authenticated"] = False
        if stream_task and not stream_task.done():
            stream_task.cancel()


async def main():
    ip = get_local_ip()
    print("=" * 45)
    print(" SERVER REMOTE LAPTOP AKTIF")
    print(f" Buka di HP : http://{ip}:8000")
    print(f" PIN Akses  : {PIN}")
    print("=" * 45)
    async with websockets.serve(client_handler, "0.0.0.0", WS_PORT):
        await asyncio.Future()


if __name__ == "__main__":
    asyncio.run(main())

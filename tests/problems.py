"""核对示例题包和初始化数据，复算 A、D 两题的答案。"""
from bisect import bisect_left
import json
from pathlib import Path
from zipfile import ZipFile

ROOT = Path(__file__).resolve().parents[1]


def lectures(data):
    count, *rows = data.splitlines()
    n = int(count)
    assert 1 <= n <= 100_000 and len(rows) == n
    events = sorted(tuple(map(int, row.split())) for row in rows)
    starts = [row[0] for row in events]
    # 从后向前考虑，结束时刻可以直接衔接下一场。
    best = [0] * (n + 1)
    for i in reversed(range(n)):
        start, end, weight = events[i]
        assert 0 <= start < end <= 10**9 and 1 <= weight <= 10**9
        best[i] = max(best[i + 1], weight + best[bisect_left(starts, end)])
    return n, best[0]


def main():
    problems = json.loads((ROOT / 'fixtures/problems.json').read_text(encoding='utf-8'))
    assert ''.join(p['id'] for p in problems) == 'ABCDEFGHIJ'
    missed_zero = False
    largest = 0
    for problem in problems:
        label = problem['id']
        with ZipFile(ROOT / f'problem-packages/xmu-{label}.zip') as archive:
            assert archive.testzip() is None, label
            files = []
            for group, folder in [('samples', 'sample'), ('tests', 'secret')]:
                assert problem[group], (label, group)
                for i, case in enumerate(problem[group], 1):
                    path = f'data/{folder}/{group}-{i:02d}'
                    files.extend([path + '.in', path + '.ans'])
                    data, answer = (archive.read(f).decode().strip() for f in files[-2:])
                    if 'input_file' in case:
                        assert case['input_file'] == path + '.in', (label, path)
                    else:
                        assert data == case['input'].strip(), (label, path)
                    assert answer == case['output'].strip(), (label, path)
                    if label == 'A':
                        n, k = map(int, data.split())
                        assert 0 <= n <= 10**9 and 1 <= k <= 10**9
                        trips = (n + k - 1) // k
                        assert trips == int(answer), path
                        if (1 if n <= k else trips) != trips:
                            assert group == 'tests' and n == 0
                            missed_zero = True
                    if label == 'D':
                        n, optimum = lectures(data)
                        assert int(answer) == optimum, path
                        if group == 'tests':
                            largest = max(largest, n)
            assert sorted(files) == sorted(f for f in archive.namelist() if f.endswith(('.in', '.ans'))), label
    assert missed_zero, 'A 题未覆盖零乘客错解'
    assert largest == 100_000, 'D 题未覆盖最大规模'
    print(f"{len(problems)} 道题，{sum(len(p['samples']) for p in problems)} 组样例，"
          f"{sum(len(p['tests']) for p in problems)} 组正式数据，A、D 题复算通过。")


if __name__ == '__main__':
    main()
